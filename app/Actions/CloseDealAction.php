<?php

namespace App\Actions;

use App\Models\DemandMatch;
use App\Models\DemandRequest;
use App\Models\LogisticsPartner;
use App\Models\Order;
use App\Models\Product;
use App\Models\SenggolNotification;
use App\Models\User;
use App\Services\InstantPayEscrowService;
use App\Services\PlatformFeeCalculator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CloseDealAction
{
    public function __construct(
        private readonly PlatformFeeCalculator $feeCalculator,
        private readonly InstantPayEscrowService $instantPayEscrow,
    ) {}

    /**
     * Close an agreed SenggolSeller match into a transactional Order with platform fee and logistics.
     *
     * @param  array{
     *     recipient_name: string,
     *     recipient_phone: string,
     *     shipping_street: string,
     *     shipping_city: string,
     *     shipping_province: string,
     *     shipping_postal_code?: ?string,
     *     payment_method: string,
     *     logistics_partner_id?: ?int,
     *     notes?: ?string,
     * }  $data
     */
    public function execute(DemandMatch $match, User $actor, array $data): Order
    {
        return DB::transaction(function () use ($match, $actor, $data): Order {
            /** @var DemandMatch $lockedMatch */
            $lockedMatch = DemandMatch::query()
                ->with(['demandRequest', 'product', 'logisticsPartner'])
                ->lockForUpdate()
                ->findOrFail($match->id);

            $demand = $lockedMatch->demandRequest;

            if ($demand->buyer_id !== $actor->id && $lockedMatch->seller_id !== $actor->id) {
                throw ValidationException::withMessages([
                    'demand_match_id' => 'Anda bukan peserta transaksi ini.',
                ]);
            }

            if ($lockedMatch->status === DemandMatch::STATUS_CLOSED) {
                throw ValidationException::withMessages([
                    'demand_match_id' => 'Kesepakatan ini sudah menjadi pesanan.',
                ]);
            }

            $unitPrice = $lockedMatch->effectiveUnitPrice();
            $quantity = $lockedMatch->effectiveQuantity();
            $subtotal = $unitPrice * $quantity;

            $logisticsPartnerId = $data['logistics_partner_id'] ?? $lockedMatch->logistics_partner_id;
            $logisticsPartner = $logisticsPartnerId !== null
                ? LogisticsPartner::query()->where('is_active', true)->find($logisticsPartnerId)
                : LogisticsPartner::defaultPartner();

            $pricing = $this->feeCalculator->calculate($subtotal, $logisticsPartner);

            $productId = $lockedMatch->product_id;
            $productName = $demand->commodity;
            $priceUnit = $demand->price_unit;

            if ($productId !== null) {
                $product = Product::query()->lockForUpdate()->find($productId);
                if ($product !== null) {
                    if ($product->stock < $quantity) {
                        throw ValidationException::withMessages([
                            'quantity' => "Stok {$product->name} tidak mencukupi. Tersedia: {$product->stock} {$product->stock_unit}.",
                        ]);
                    }

                    $product->decrement('stock', $quantity);
                    $productName = $product->name;
                    $priceUnit = $product->price_unit;
                }
            }

            $order = Order::query()->create([
                'user_id' => $demand->buyer_id,
                'seller_id' => $lockedMatch->seller_id,
                'logistics_partner_id' => $logisticsPartner?->id,
                'order_number' => Order::generateOrderNumber(),
                'status' => 'pending',
                'recipient_name' => $data['recipient_name'],
                'recipient_phone' => $data['recipient_phone'],
                'shipping_street' => $data['shipping_street'],
                'shipping_city' => $data['shipping_city'],
                'shipping_province' => $data['shipping_province'],
                'shipping_postal_code' => $data['shipping_postal_code'] ?? null,
                'payment_method' => $data['payment_method'],
                'subtotal' => $pricing['subtotal'],
                'platform_fee_rate' => $pricing['effective_fee_rate'],
                'platform_fee' => $pricing['platform_fee'],
                'shipping_cost' => $pricing['shipping_cost'],
                'total' => $pricing['total'],
                'notes' => $data['notes'] ?? $lockedMatch->shipping_notes,
            ]);

            if ($productId !== null) {
                $order->items()->create([
                    'product_id' => $productId,
                    'product_name' => $productName,
                    'unit_price' => $unitPrice,
                    'price_unit' => $priceUnit,
                    'quantity' => $quantity,
                    'line_total' => $subtotal,
                ]);
            }

            if ($data['payment_method'] === 'instant_pay') {
                $buyer = User::query()->findOrFail($demand->buyer_id);
                $this->instantPayEscrow->createAutoEscrowForOrder($order, $buyer, [[
                    'seller_id' => $lockedMatch->seller_id,
                    'product_id' => $productId,
                    'item_name' => "{$productName} ({$quantity} {$priceUnit})",
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'subtotal' => $subtotal,
                ]], $logisticsPartner);
            }

            $lockedMatch->update([
                'status' => DemandMatch::STATUS_CLOSED,
                'logistics_partner_id' => $logisticsPartner?->id,
                'order_id' => $order->id,
            ]);

            $demand->update(['status' => DemandRequest::STATUS_CLOSED]);

            $notifyRecipient = $actor->id === $demand->buyer_id ? $lockedMatch->seller_id : $demand->buyer_id;
            SenggolNotification::query()->create([
                'user_id' => $notifyRecipient,
                'type' => SenggolNotification::TYPE_DEAL_AGREED,
                'title' => "Pesanan {$order->order_number} berhasil dibuat",
                'body' => "Deal {$quantity} {$priceUnit} {$productName} total Rp ".number_format($order->total, 0, ',', '.')." (termasuk fee platform {$order->platform_fee_rate}%).",
                'data' => [
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'demand_match_id' => $lockedMatch->id,
                ],
            ]);

            return $order->load(['items', 'logisticsPartner']);
        });
    }
}
