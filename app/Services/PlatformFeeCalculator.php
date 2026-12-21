<?php

namespace App\Services;

use App\Models\LogisticsPartner;

final class PlatformFeeCalculator
{
    /**
     * Calculate platform transaction fee (1-5%) with optional sponsored logistics discount.
     *
     * @return array{
     *     subtotal: int,
     *     base_fee_rate: float,
     *     fee_discount_percent: float,
     *     effective_fee_rate: float,
     *     platform_fee: int,
     *     shipping_cost: int,
     *     total: int
     * }
     */
    public function calculate(int $subtotal, ?LogisticsPartner $logisticsPartner = null, ?float $customRate = null): array
    {
        $minRate = (float) config('supplylink.transaction_fee.min_rate', 1.0);
        $maxRate = (float) config('supplylink.transaction_fee.max_rate', 5.0);
        $defaultRate = (float) config('supplylink.transaction_fee.default_rate', 2.0);

        $baseRate = max($minRate, min($maxRate, $customRate ?? $defaultRate));
        $discountPercent = ($logisticsPartner !== null && $logisticsPartner->is_sponsored)
            ? max(0.0, (float) $logisticsPartner->fee_discount_percent)
            : 0.0;

        $effectiveRate = round(max(0.0, $baseRate - $discountPercent), 2);
        $platformFee = (int) round($subtotal * ($effectiveRate / 100));
        $shippingCost = $logisticsPartner?->base_shipping_cost ?? 0;

        return [
            'subtotal' => $subtotal,
            'base_fee_rate' => $baseRate,
            'fee_discount_percent' => $discountPercent,
            'effective_fee_rate' => $effectiveRate,
            'platform_fee' => $platformFee,
            'shipping_cost' => $shippingCost,
            'total' => $subtotal + $platformFee + $shippingCost,
        ];
    }
}
