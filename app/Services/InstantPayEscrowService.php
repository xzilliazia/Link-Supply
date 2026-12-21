<?php

namespace App\Services;

use App\Models\InstantPaySchedule;
use App\Models\InstantPayTransaction;
use App\Models\LogisticsPartner;
use App\Models\Order;
use App\Models\SenggolNotification;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class InstantPayEscrowService
{
    public function __construct(
        private readonly PlatformFeeCalculator $feeCalculator,
    ) {}

    /**
     * Save or update a buyer's initial InstantPay configuration.
     *
     * @param  array{
     *     instant_pay_enabled: bool,
     *     instant_pay_frequency: string,
     *     instant_pay_time: string,
     *     instant_pay_method: string,
     *     instant_pay_day_of_week?: ?int,
     *     instant_pay_date?: ?string,
     * }  $data
     */
    public function updateConfiguration(User $buyer, array $data): User
    {
        $buyer->update([
            'instant_pay_enabled' => (bool) $data['instant_pay_enabled'],
            'instant_pay_frequency' => $data['instant_pay_frequency'],
            'instant_pay_time' => $data['instant_pay_time'],
            'instant_pay_method' => $data['instant_pay_method'],
            'instant_pay_day_of_week' => $data['instant_pay_day_of_week'] ?? null,
            'instant_pay_date' => $data['instant_pay_date'] ?? null,
        ]);

        return $buyer->fresh();
    }

    /**
     * Automatically split an Order across each involved seller and hold funds in SupplyLink escrow
     * using the buyer's saved InstantPay configuration.
     *
     * @param  array<int, array{
     *     seller_id: int,
     *     product_id: ?int,
     *     item_name: string,
     *     quantity: int,
     *     unit_price: int,
     *     subtotal: int,
     * }>  $sellerBuckets
     * @return Collection<int, InstantPayTransaction>
     */
    public function createAutoEscrowForOrder(
        Order $order,
        User $buyer,
        array $sellerBuckets,
        ?LogisticsPartner $logisticsPartner = null,
    ): Collection {
        if (! $buyer->instant_pay_enabled) {
            throw ValidationException::withMessages([
                'payment_method' => 'Aktifkan konfigurasi awal InstantPay terlebih dahulu sebelum memilih pembayaran InstantPay.',
            ]);
        }

        if ($sellerBuckets === []) {
            throw ValidationException::withMessages([
                'items' => 'Tidak ada supplier yang terhubung pada pesanan ini untuk InstantPay.',
            ]);
        }

        $nextRunAt = $this->computeNextRunAt(
            $buyer->instant_pay_frequency,
            $buyer->instant_pay_time,
            $buyer->instant_pay_date?->toDateString(),
            $buyer->instant_pay_day_of_week,
        );

        /** @var Collection<int, InstantPayTransaction> $createdTransactions */
        $createdTransactions = collect();

        foreach ($sellerBuckets as $bucket) {
            $sellerId = (int) $bucket['seller_id'];

            if ($sellerId === $buyer->id) {
                throw ValidationException::withMessages([
                    'items' => 'InstantPay tidak dapat digunakan untuk membeli produk milik sendiri.',
                ]);
            }

            $schedule = InstantPaySchedule::query()->create([
                'buyer_id' => $buyer->id,
                'seller_id' => $sellerId,
                'product_id' => $bucket['product_id'],
                'item_name' => $bucket['item_name'],
                'quantity' => $bucket['quantity'],
                'unit_price' => $bucket['unit_price'],
                'total_amount' => $bucket['subtotal'],
                'frequency' => $buyer->instant_pay_frequency,
                'schedule_date' => $buyer->instant_pay_date?->toDateString(),
                'schedule_day_of_week' => $buyer->instant_pay_day_of_week,
                'schedule_time' => $buyer->instant_pay_time,
                'payment_method' => $buyer->instant_pay_method,
                'logistics_partner_id' => $logisticsPartner?->id,
                'status' => InstantPaySchedule::STATUS_ACTIVE,
                'next_run_at' => $nextRunAt,
            ]);

            $pricing = $this->feeCalculator->calculate($bucket['subtotal'], $logisticsPartner);

            $transaction = InstantPayTransaction::query()->create([
                'instant_pay_schedule_id' => $schedule->id,
                'buyer_id' => $buyer->id,
                'seller_id' => $sellerId,
                'order_id' => $order->id,
                'reference_code' => InstantPayTransaction::generateReferenceCode(),
                'amount' => $bucket['subtotal'] + $pricing['platform_fee'],
                'platform_fee_rate' => $pricing['effective_fee_rate'],
                'platform_fee' => $pricing['platform_fee'],
                'seller_payout' => $bucket['subtotal'],
                'payment_method' => $buyer->instant_pay_method,
                'escrow_status' => InstantPayTransaction::ESCROW_HELD,
                'paid_at' => now(),
            ]);

            SenggolNotification::query()->create([
                'user_id' => $sellerId,
                'type' => SenggolNotification::TYPE_INSTANTPAY_ESCROW,
                'title' => "Order {$order->order_number} via InstantPay masuk Rekening SupplyLink",
                'body' => 'Dana Rp '.number_format($transaction->seller_payout, 0, ',', '.')." untuk {$bucket['item_name']} ditahan aman di escrow SupplyLink (jadwal {$schedule->schedule_time}).",
                'data' => [
                    'order_id' => $order->id,
                    'instant_pay_transaction_id' => $transaction->id,
                    'reference_code' => $transaction->reference_code,
                    'escrow_status' => $transaction->escrow_status,
                ],
            ]);

            $createdTransactions->push($transaction);
        }

        $order->update(['escrow_status' => InstantPayTransaction::ESCROW_HELD]);

        return $createdTransactions;
    }

    /**
     * Create a buyer-defined recurring InstantPay schedule agreed with a supplier.
     *
     * @param  array{
     *     seller_id: int,
     *     product_id?: ?int,
     *     item_name: string,
     *     quantity: int,
     *     unit_price: int,
     *     frequency: string,
     *     schedule_date?: ?string,
     *     schedule_day_of_week?: ?int,
     *     schedule_time: string,
     *     payment_method: string,
     *     logistics_partner_id?: ?int,
     * }  $data
     */
    public function createSchedule(User $buyer, array $data): InstantPaySchedule
    {
        if ((int) $data['seller_id'] === $buyer->id) {
            throw ValidationException::withMessages([
                'seller_id' => 'Supplier tujuan tidak boleh akun sendiri.',
            ]);
        }

        $totalAmount = (int) $data['quantity'] * (int) $data['unit_price'];
        $nextRunAt = $this->computeNextRunAt(
            $data['frequency'],
            $data['schedule_time'],
            $data['schedule_date'] ?? null,
            $data['schedule_day_of_week'] ?? null,
        );

        return InstantPaySchedule::query()->create([
            'buyer_id' => $buyer->id,
            'seller_id' => $data['seller_id'],
            'product_id' => $data['product_id'] ?? null,
            'item_name' => $data['item_name'],
            'quantity' => $data['quantity'],
            'unit_price' => $data['unit_price'],
            'total_amount' => $totalAmount,
            'frequency' => $data['frequency'],
            'schedule_date' => $data['schedule_date'] ?? null,
            'schedule_day_of_week' => $data['schedule_day_of_week'] ?? null,
            'schedule_time' => $data['schedule_time'],
            'payment_method' => $data['payment_method'],
            'logistics_partner_id' => $data['logistics_partner_id'] ?? null,
            'status' => InstantPaySchedule::STATUS_ACTIVE,
            'next_run_at' => $nextRunAt,
        ]);
    }

    /**
     * Record a buyer InstantPay payment and hold funds safely in SupplyLink escrow account.
     */
    public function payToEscrow(InstantPaySchedule $schedule, User $buyer): InstantPayTransaction
    {
        if ($schedule->buyer_id !== $buyer->id) {
            throw ValidationException::withMessages([
                'schedule_id' => 'Anda tidak berhak membayar jadwal InstantPay ini.',
            ]);
        }

        if ($schedule->status !== InstantPaySchedule::STATUS_ACTIVE) {
            throw ValidationException::withMessages([
                'schedule_id' => 'Jadwal InstantPay tidak aktif.',
            ]);
        }

        return DB::transaction(function () use ($schedule, $buyer): InstantPayTransaction {
            $logisticsPartner = $schedule->logistics_partner_id !== null
                ? LogisticsPartner::query()->find($schedule->logistics_partner_id)
                : LogisticsPartner::defaultPartner();

            $pricing = $this->feeCalculator->calculate($schedule->total_amount, $logisticsPartner);

            $transaction = InstantPayTransaction::query()->create([
                'instant_pay_schedule_id' => $schedule->id,
                'buyer_id' => $buyer->id,
                'seller_id' => $schedule->seller_id,
                'reference_code' => InstantPayTransaction::generateReferenceCode(),
                'amount' => $pricing['total'],
                'platform_fee_rate' => $pricing['effective_fee_rate'],
                'platform_fee' => $pricing['platform_fee'],
                'seller_payout' => $schedule->total_amount,
                'payment_method' => $schedule->payment_method,
                'escrow_status' => InstantPayTransaction::ESCROW_HELD,
                'paid_at' => now(),
            ]);

            SenggolNotification::query()->create([
                'user_id' => $schedule->seller_id,
                'type' => SenggolNotification::TYPE_INSTANTPAY_ESCROW,
                'title' => "InstantPay {$transaction->reference_code} masuk ke Rekening SupplyLink",
                'body' => 'Dana Rp '.number_format($transaction->seller_payout, 0, ',', '.')." untuk {$schedule->item_name} ({$schedule->quantity} unit) ditahan di rekening SupplyLink. Kirim barang sesuai jadwal {$schedule->schedule_time}.",
                'data' => [
                    'instant_pay_transaction_id' => $transaction->id,
                    'reference_code' => $transaction->reference_code,
                    'escrow_status' => $transaction->escrow_status,
                ],
            ]);

            return $transaction->load(['schedule', 'buyer', 'seller']);
        });
    }

    /**
     * Buyer confirms goods have arrived ("Barang Sudah Sampai") -> release escrow funds to supplier balance.
     */
    public function confirmDeliveryAndRelease(InstantPayTransaction $transaction, User $buyer): InstantPayTransaction
    {
        return DB::transaction(function () use ($transaction, $buyer): InstantPayTransaction {
            /** @var InstantPayTransaction $lockedTx */
            $lockedTx = InstantPayTransaction::query()
                ->with(['schedule', 'seller'])
                ->lockForUpdate()
                ->findOrFail($transaction->id);

            if ($lockedTx->buyer_id !== $buyer->id) {
                throw ValidationException::withMessages([
                    'transaction_id' => 'Hanya buyer terkait yang dapat mengonfirmasi barang sampai.',
                ]);
            }

            if ($lockedTx->escrow_status !== InstantPayTransaction::ESCROW_HELD) {
                throw ValidationException::withMessages([
                    'transaction_id' => 'Dana escrow transaksi ini sudah dicairkan atau tidak dalam status ditahan.',
                ]);
            }

            /** @var User $seller */
            $seller = User::query()->lockForUpdate()->findOrFail($lockedTx->seller_id);
            $seller->increment('escrow_balance', $lockedTx->seller_payout);

            $now = now();
            $lockedTx->update([
                'escrow_status' => InstantPayTransaction::ESCROW_RELEASED,
                'confirmed_delivered_at' => $now,
                'released_at' => $now,
            ]);

            SenggolNotification::query()->create([
                'user_id' => $seller->id,
                'type' => SenggolNotification::TYPE_INSTANTPAY_RELEASED,
                'title' => "Dana InstantPay {$lockedTx->reference_code} dicairkan",
                'body' => 'Buyer telah menekan Barang Sudah Sampai. Dana Rp '.number_format($lockedTx->seller_payout, 0, ',', '.').' masuk ke saldo supplier Anda.',
                'data' => [
                    'instant_pay_transaction_id' => $lockedTx->id,
                    'reference_code' => $lockedTx->reference_code,
                    'seller_payout' => $lockedTx->seller_payout,
                ],
            ]);

            return $lockedTx->fresh(['schedule', 'buyer', 'seller']);
        });
    }

    private function computeNextRunAt(string $frequency, string $scheduleTime, ?string $scheduleDate, ?int $dayOfWeek): CarbonImmutable
    {
        [$hour, $minute] = array_map('intval', explode(':', $scheduleTime));
        $now = CarbonImmutable::now();

        if ($frequency === InstantPaySchedule::FREQUENCY_CUSTOM && $scheduleDate !== null) {
            return CarbonImmutable::parse($scheduleDate)->setTime($hour, $minute);
        }

        if ($frequency === InstantPaySchedule::FREQUENCY_WEEKLY && $dayOfWeek !== null) {
            $candidate = $now->setTime($hour, $minute);
            $daysAhead = ($dayOfWeek - $candidate->dayOfWeek + 7) % 7;
            if ($daysAhead === 0 && $candidate->isPast()) {
                $daysAhead = 7;
            }

            return $candidate->addDays($daysAhead);
        }

        $todayAtTime = $now->setTime($hour, $minute);

        return $todayAtTime->isPast() ? $todayAtTime->addDay() : $todayAtTime;
    }
}
