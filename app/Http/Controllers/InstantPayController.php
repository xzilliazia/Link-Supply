<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInstantPayScheduleRequest;
use App\Models\DemandMatch;
use App\Models\InstantPaySchedule;
use App\Models\InstantPayTransaction;
use App\Models\LogisticsPartner;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\InstantPayEscrowService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class InstantPayController extends Controller
{
    private const MAX_CONNECTED_SUPPLIERS = 20;

    private const MAX_SEARCH_RESULTS = 10;

    public function index(Request $request): View|JsonResponse
    {
        $user = $request->user();

        $schedules = InstantPaySchedule::query()
            ->with(['buyer', 'seller', 'product', 'logisticsPartner'])
            ->where(static function ($query) use ($user): void {
                $query->where('buyer_id', $user->id)
                    ->orWhere('seller_id', $user->id);
            })
            ->latest()
            ->get();

        $transactions = InstantPayTransaction::query()
            ->with(['schedule', 'buyer', 'seller'])
            ->where(static function ($query) use ($user): void {
                $query->where('buyer_id', $user->id)
                    ->orWhere('seller_id', $user->id);
            })
            ->latest()
            ->get();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => [
                    'escrow_balance' => $user->escrow_balance,
                    'configuration' => [
                        'enabled' => $user->instant_pay_enabled,
                        'frequency' => $user->instant_pay_frequency,
                        'time' => $user->instant_pay_time,
                        'payment_method' => $user->instant_pay_method,
                        'day_of_week' => $user->instant_pay_day_of_week,
                        'date' => $user->instant_pay_date?->toDateString(),
                    ],
                    'schedules' => $schedules,
                    'transactions' => $transactions,
                ],
            ]);
        }

        $prefill = $this->resolvePrefill($request, $user);
        $connectedSuppliers = $this->connectedSuppliersFor($user, $prefill['seller']);

        $logisticsPartners = LogisticsPartner::query()
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderByDesc('is_sponsored')
            ->get();

        return view('instant-pay.index', [
            'user' => $user,
            'schedules' => $schedules,
            'transactions' => $transactions,
            'connectedSuppliers' => $connectedSuppliers,
            'prefill' => $prefill,
            'logisticsPartners' => $logisticsPartners,
            'paymentMethods' => config('supplylink.payment_methods', []),
        ]);
    }

    public function searchSuppliers(Request $request): JsonResponse
    {
        $keyword = trim((string) $request->query('q', ''));

        if (mb_strlen($keyword) < 2) {
            return response()->json([
                'success' => true,
                'message' => 'Masukkan minimal 2 karakter untuk mencari supplier.',
                'data' => [],
            ]);
        }

        $suppliers = User::query()
            ->select(['id', 'name', 'location', 'province', 'is_premium_supplier'])
            ->where('role', User::ROLE_SELLER)
            ->where('id', '!=', $request->user()->id)
            ->where(static function ($query) use ($keyword): void {
                $query->where('name', 'like', "%{$keyword}%")
                    ->orWhere('location', 'like', "%{$keyword}%")
                    ->orWhere('province', 'like', "%{$keyword}%")
                    ->orWhereHas('products', static function ($productQuery) use ($keyword): void {
                        $productQuery->where('name', 'like', "%{$keyword}%");
                    });
            })
            ->orderByDesc('is_premium_supplier')
            ->orderBy('name')
            ->limit(self::MAX_SEARCH_RESULTS)
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Hasil pencarian supplier berhasil dimuat.',
            'data' => $suppliers,
        ]);
    }

    public function updateSettings(Request $request, InstantPayEscrowService $escrow): RedirectResponse|JsonResponse
    {
        $allowedMethods = array_keys(config('supplylink.payment_methods', []));

        $validated = $request->validate([
            'instant_pay_enabled' => ['nullable', 'boolean'],
            'instant_pay_frequency' => ['required', Rule::in([
                InstantPaySchedule::FREQUENCY_DAILY,
                InstantPaySchedule::FREQUENCY_WEEKLY,
                InstantPaySchedule::FREQUENCY_CUSTOM,
            ])],
            'instant_pay_time' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'instant_pay_method' => ['required', 'string', Rule::in($allowedMethods)],
            'instant_pay_day_of_week' => ['nullable', 'required_if:instant_pay_frequency,weekly', 'integer', 'min:0', 'max:6'],
            'instant_pay_date' => ['nullable', 'required_if:instant_pay_frequency,custom', 'date'],
        ]);

        $validated['instant_pay_enabled'] = $request->boolean('instant_pay_enabled');

        $updatedUser = $escrow->updateConfiguration($request->user(), $validated);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Konfigurasi InstantPay berhasil disimpan.',
                'data' => [
                    'enabled' => $updatedUser->instant_pay_enabled,
                    'frequency' => $updatedUser->instant_pay_frequency,
                    'time' => $updatedUser->instant_pay_time,
                    'payment_method' => $updatedUser->instant_pay_method,
                ],
            ]);
        }

        $statusLabel = $updatedUser->instant_pay_enabled
            ? 'Konfigurasi InstantPay aktif! Pilihan InstantPay kini muncul otomatis di halaman Pembayaran.'
            : 'Konfigurasi InstantPay dinonaktifkan.';

        return redirect()
            ->route('instant-pay.index')
            ->with('status', $statusLabel);
    }

    public function storeSchedule(StoreInstantPayScheduleRequest $request, InstantPayEscrowService $escrow): RedirectResponse|JsonResponse
    {
        $schedule = $escrow->createSchedule($request->user(), $request->validated());

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Jadwal InstantPay berhasil dibuat.',
                'data' => $schedule->load(['seller', 'logisticsPartner']),
            ], 201);
        }

        return redirect()
            ->route('instant-pay.index')
            ->with('status', "Jadwal InstantPay {$schedule->item_name} (pukul {$schedule->schedule_time}) berhasil disimpan!");
    }

    public function pay(Request $request, InstantPaySchedule $schedule, InstantPayEscrowService $escrow): RedirectResponse|JsonResponse
    {
        $transaction = $escrow->payToEscrow($schedule, $request->user());

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Pembayaran diterima dan dana ditahan aman di Rekening SupplyLink.',
                'data' => $transaction,
            ], 201);
        }

        return redirect()
            ->route('instant-pay.index')
            ->with('status', "Pembayaran {$transaction->reference_code} berhasil! Dana ditahan di Rekening SupplyLink hingga Anda menekan Barang Sudah Sampai.");
    }

    public function confirmDelivery(Request $request, InstantPayTransaction $transaction, InstantPayEscrowService $escrow): RedirectResponse|JsonResponse
    {
        $released = $escrow->confirmDeliveryAndRelease($transaction, $request->user());

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Barang dikonfirmasi sampai. Dana telah dikirim ke supplier.',
                'data' => $released,
            ]);
        }

        return redirect()
            ->route('instant-pay.index')
            ->with('status', 'Konfirmasi diterima! Dana Rp '.number_format($released->seller_payout, 0, ',', '.')." untuk {$released->reference_code} telah diteruskan ke rekening supplier.");
    }

    /**
     * Load at most 20 suppliers connected to the buyer through SenggolSeller deals, past orders, or active schedules.
     *
     * @return Collection<int, User>
     */
    private function connectedSuppliersFor(User $buyer, ?User $prefilledSeller): Collection
    {
        $matchedSellerIds = DemandMatch::query()
            ->whereIn('status', [
                DemandMatch::STATUS_ACCEPTED,
                DemandMatch::STATUS_SELECTED,
                DemandMatch::STATUS_AGREED,
                DemandMatch::STATUS_CLOSED,
            ])
            ->whereHas('demandRequest', static fn ($query) => $query->where('buyer_id', $buyer->id))
            ->latest()
            ->limit(self::MAX_CONNECTED_SUPPLIERS)
            ->pluck('seller_id');

        $orderedSellerIds = Order::query()
            ->where('user_id', $buyer->id)
            ->whereNotNull('seller_id')
            ->latest()
            ->limit(self::MAX_CONNECTED_SUPPLIERS)
            ->pluck('seller_id');

        $scheduledSellerIds = InstantPaySchedule::query()
            ->where('buyer_id', $buyer->id)
            ->latest()
            ->limit(self::MAX_CONNECTED_SUPPLIERS)
            ->pluck('seller_id');

        $sellerIds = collect()
            ->when($prefilledSeller !== null, static fn ($ids) => $ids->push($prefilledSeller->id))
            ->merge($matchedSellerIds)
            ->merge($orderedSellerIds)
            ->merge($scheduledSellerIds)
            ->filter(static fn ($id): bool => (int) $id !== $buyer->id)
            ->unique()
            ->take(self::MAX_CONNECTED_SUPPLIERS)
            ->values();

        if ($sellerIds->isEmpty()) {
            return new Collection;
        }

        return User::query()
            ->select(['id', 'name', 'location', 'province', 'is_premium_supplier'])
            ->where('role', User::ROLE_SELLER)
            ->whereIn('id', $sellerIds)
            ->orderBy('name')
            ->get();
    }

    /**
     * Resolve prefilled schedule data from a SenggolSeller Deal (?match_id=) or Product (?product_id=).
     *
     * @return array{
     *     seller: ?User,
     *     product_id: ?int,
     *     item_name: ?string,
     *     quantity: ?int,
     *     unit_price: ?int,
     *     logistics_partner_id: ?int
     * }
     */
    private function resolvePrefill(Request $request, User $user): array
    {
        $empty = [
            'seller' => null,
            'product_id' => null,
            'item_name' => null,
            'quantity' => null,
            'unit_price' => null,
            'logistics_partner_id' => null,
        ];

        $matchId = $request->integer('match_id');
        if ($matchId > 0) {
            $match = DemandMatch::query()
                ->with(['demandRequest', 'seller', 'product'])
                ->find($matchId);

            if ($match !== null && $match->demandRequest->buyer_id === $user->id) {
                return [
                    'seller' => $match->seller,
                    'product_id' => $match->product_id,
                    'item_name' => $match->product?->name ?? $match->demandRequest->commodity,
                    'quantity' => $match->effectiveQuantity(),
                    'unit_price' => $match->effectiveUnitPrice(),
                    'logistics_partner_id' => $match->logistics_partner_id,
                ];
            }
        }

        $productId = $request->integer('product_id');
        if ($productId > 0) {
            $product = Product::query()->with('seller')->find($productId);

            if ($product !== null && $product->seller !== null && $product->seller->id !== $user->id) {
                return [
                    'seller' => $product->seller,
                    'product_id' => $product->id,
                    'item_name' => $product->name,
                    'quantity' => max(1, $product->min_order),
                    'unit_price' => $product->price,
                    'logistics_partner_id' => null,
                ];
            }
        }

        return $empty;
    }
}
