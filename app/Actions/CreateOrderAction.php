<?php

namespace App\Actions;

use App\Models\LogisticsPartner;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\InstantPayEscrowService;
use App\Services\PlatformFeeCalculator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateOrderAction
{
    public function __construct(
        private readonly ?PlatformFeeCalculator $feeCalculator = null,
        private readonly ?InstantPayEscrowService $instantPayEscrow = null,
    ) {}

    /**
     * Create a new order from validated request data.
     *
     * When payment_method === 'instant_pay', automatically groups purchased items
     * across each distinct seller and creates per-seller InstantPay schedules & escrow holds.
     *
     * @param  array{
     *     items: array<int, array{product_id: int, quantity: int}>,
     *     recipient_name: string,
     *     recipient_phone: string,
     *     shipping_street: string,
     *     shipping_city: string,
     *     shipping_province: string,
     *     shipping_postal_code?: ?string,
     *     payment_method: string,
     *     logistics_partner_id?: ?int,
     *     apply_platform_fee?: bool,
     *     notes?: ?string,
     *     user_id?: ?int,
     * }  $data
     *
     * @throws ValidationException
     */
    public function execute(array $data): Order
    {
        return DB::transaction(function () use ($data): Order {
            $subtotal = 0;
            $orderItems = [];
            $primarySellerId = null;
            $isInstantPay = $data['payment_method'] === 'instant_pay';
            $buyer = ! empty($data['user_id']) ? User::query()->find((int) $data['user_id']) : null;

            if ($isInstantPay && $buyer === null) {
                throw ValidationException::withMessages([
                    'payment_method' => 'Masuk ke akun Anda untuk membayar dengan InstantPay.',
                ]);
            }

            $fallbackSellerId = null;
            /** @var array<int, array{seller_id: int, product_id: ?int, names: list<string>, quantity: int, unit_price: int, subtotal: int}> $bucketsBySeller */
            $bucketsBySeller = [];

            foreach ($data['items'] as $index => $item) {
                $product = Product::query()
                    ->lockForUpdate()
                    ->find($item['product_id']);

                if ($product === null) {
                    throw ValidationException::withMessages([
                        "items.{$index}.product_id" => "Produk dengan ID {$item['product_id']} tidak ditemukan.",
                    ]);
                }

                $quantity = $item['quantity'];

                if ($quantity < $product->min_order) {
                    throw ValidationException::withMessages([
                        "items.{$index}.quantity" => "Minimal pemesanan {$product->name} adalah {$product->min_order} {$product->min_order_unit}.",
                    ]);
                }

                if ($product->stock < $quantity) {
                    throw ValidationException::withMessages([
                        "items.{$index}.quantity" => "Stok {$product->name} tidak mencukupi. Tersedia: {$product->stock} {$product->stock_unit}.",
                    ]);
                }

                $product->decrement('stock', $quantity);

                $lineTotal = $product->price * $quantity;
                $subtotal += $lineTotal;
                $primarySellerId ??= $product->user_id;

                $orderItems[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'unit_price' => $product->price,
                    'price_unit' => $product->price_unit,
                    'quantity' => $quantity,
                    'line_total' => $lineTotal,
                ];

                if ($isInstantPay) {
                    $resolvedSellerId = $product->user_id;
                    if ($resolvedSellerId === null) {
                        $fallbackSellerId ??= User::query()
                            ->where('id', '!=', $buyer?->id)
                            ->where(static function ($query): void {
                                $query->where('is_admin', true)
                                    ->orWhere('role', User::ROLE_SELLER);
                            })
                            ->orderByDesc('is_admin')
                            ->value('id');
                        $resolvedSellerId = $fallbackSellerId;
                    }

                    if ($resolvedSellerId === null) {
                        throw ValidationException::withMessages([
                            "items.{$index}.product_id" => "Produk {$product->name} belum terhubung ke akun supplier untuk InstantPay.",
                        ]);
                    }

                    $sellerKey = (int) $resolvedSellerId;
                    if (! isset($bucketsBySeller[$sellerKey])) {
                        $bucketsBySeller[$sellerKey] = [
                            'seller_id' => $sellerKey,
                            'product_id' => $product->id,
                            'names' => [],
                            'quantity' => 0,
                            'unit_price' => $product->price,
                            'subtotal' => 0,
                        ];
                    }

                    $bucketsBySeller[$sellerKey]['names'][] = "{$product->name} ({$quantity} {$product->price_unit})";
                    $bucketsBySeller[$sellerKey]['quantity'] += $quantity;
                    $bucketsBySeller[$sellerKey]['subtotal'] += $lineTotal;
                }
            }

            $logisticsPartner = null;
            $platformFeeRate = 0.0;
            $platformFee = 0;
            $shippingCost = 0;
            $total = $subtotal;

            $applyFee = $isInstantPay
                || (bool) ($data['apply_platform_fee'] ?? false)
                || ! empty($data['logistics_partner_id']);

            if ($applyFee) {
                $logisticsPartner = ! empty($data['logistics_partner_id'])
                    ? LogisticsPartner::query()->where('is_active', true)->find((int) $data['logistics_partner_id'])
                    : LogisticsPartner::defaultPartner();

                $calculator = $this->feeCalculator ?? new PlatformFeeCalculator;
                $pricing = $calculator->calculate($subtotal, $logisticsPartner);

                $platformFeeRate = $pricing['effective_fee_rate'];
                $platformFee = $pricing['platform_fee'];
                $shippingCost = $pricing['shipping_cost'];
                $total = $pricing['total'];
            }

            $order = Order::query()->create([
                'user_id' => $buyer?->id,
                'seller_id' => $primarySellerId,
                'logistics_partner_id' => $logisticsPartner?->id,
                'order_number' => Order::generateOrderNumber(),
                'status' => 'pending',
                'recipient_name' => $data['recipient_name'],
                'recipient_phone' => $data['recipient_phone'],
                'shipping_street' => $data['shipping_street'],
                'shipping_city' => $data['shipping_city'],
                'shipping_province' => $data['shipping_province'],
                'shipping_postal_code' => $data['shipping_postal_code'] ?? null,
                'payment_method' => $isInstantPay && $buyer !== null
                    ? 'instant_pay'
                    : $data['payment_method'],
                'subtotal' => $subtotal,
                'platform_fee_rate' => $platformFeeRate,
                'platform_fee' => $platformFee,
                'shipping_cost' => $shippingCost,
                'total' => $total,
                'notes' => $data['notes'] ?? null,
            ]);

            $order->items()->createMany($orderItems);

            if ($isInstantPay && $buyer !== null) {
                $formattedBuckets = array_values(array_map(
                    static fn (array $bucket): array => [
                        'seller_id' => $bucket['seller_id'],
                        'product_id' => count($bucket['names']) === 1 ? $bucket['product_id'] : null,
                        'item_name' => implode(', ', $bucket['names']),
                        'quantity' => $bucket['quantity'],
                        'unit_price' => count($bucket['names']) === 1
                            ? $bucket['unit_price']
                            : (int) max(1, round($bucket['subtotal'] / max(1, $bucket['quantity']))),
                        'subtotal' => $bucket['subtotal'],
                    ],
                    $bucketsBySeller,
                ));

                $escrowService = $this->instantPayEscrow ?? new InstantPayEscrowService($this->feeCalculator ?? new PlatformFeeCalculator);
                $escrowService->createAutoEscrowForOrder($order, $buyer, $formattedBuckets, $logisticsPartner);
            }

            return $order->fresh(['items', 'logisticsPartner']);
        });
    }
}
