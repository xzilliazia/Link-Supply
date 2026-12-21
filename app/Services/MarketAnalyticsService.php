<?php

namespace App\Services;

use App\Models\DemandMatch;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Collection;

final class MarketAnalyticsService
{
    /**
     * Build commodity & province price analytics for subscribed buyers.
     *
     * @return array{
     *     by_category: Collection<int, array{category: string, listings: int, min_price: int, avg_price: int, max_price: int}>,
     *     by_province: Collection<int, array{province: string, listings: int, avg_price: int}>,
     *     recent_deals_avg_price: ?int,
     *     closed_deals_count: int
     * }
     */
    public function summary(): array
    {
        $products = Product::query()->with('category')->get();

        $byCategory = $products
            ->groupBy(static fn (Product $product): string => $product->category?->name ?? 'Lainnya')
            ->map(static fn (Collection $group, string $categoryName): array => [
                'category' => $categoryName,
                'listings' => $group->count(),
                'min_price' => (int) $group->min('price'),
                'avg_price' => (int) round((float) $group->avg('price')),
                'max_price' => (int) $group->max('price'),
            ])
            ->values();

        $byProvince = $products
            ->groupBy('province')
            ->map(static fn (Collection $group, string $province): array => [
                'province' => $province,
                'listings' => $group->count(),
                'avg_price' => (int) round((float) $group->avg('price')),
            ])
            ->sortBy('avg_price')
            ->values();

        $closedDeals = DemandMatch::query()
            ->where('status', DemandMatch::STATUS_CLOSED)
            ->whereNotNull('agreed_unit_price')
            ->get();

        $recentDealsAvg = $closedDeals->isNotEmpty()
            ? (int) round((float) $closedDeals->avg(static fn (DemandMatch $match): int => max(1, $match->agreed_unit_price - $match->discount_amount)))
            : null;

        return [
            'by_category' => $byCategory,
            'by_province' => $byProvince,
            'recent_deals_avg_price' => $recentDealsAvg,
            'closed_deals_count' => $closedDeals->count(),
        ];
    }

    /**
     * Return verified premium suppliers and their products.
     *
     * @return Collection<int, User>
     */
    public function premiumSuppliers(): Collection
    {
        return User::query()
            ->where('role', User::ROLE_SELLER)
            ->where('is_premium_supplier', true)
            ->with(['products' => static fn ($query) => $query->with('category')->orderByDesc('rating')])
            ->orderBy('name')
            ->get();
    }
}
