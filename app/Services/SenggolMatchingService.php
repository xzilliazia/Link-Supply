<?php

namespace App\Services;

use App\Models\DemandMatch;
use App\Models\DemandRequest;
use App\Models\Product;
use App\Models\SenggolNotification;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class SenggolMatchingService
{
    /**
     * Match a newly created demand request against seller listings and notify sellers with >= threshold criteria.
     *
     * @return Collection<int, DemandMatch>
     */
    public function matchAndNotify(DemandRequest $demand): Collection
    {
        $threshold = (int) config('supplylink.matching.threshold', 3);
        $candidates = $this->scoreCandidateProducts($demand);

        /** @var Collection<int, DemandMatch> $createdMatches */
        $createdMatches = collect();
        $seenSellerIds = [];

        foreach ($candidates as $candidate) {
            /** @var Product $product */
            $product = $candidate['product'];
            $sellerId = (int) $product->user_id;

            if (isset($seenSellerIds[$sellerId])) {
                continue;
            }

            if ($candidate['score'] < $threshold) {
                continue;
            }

            $seenSellerIds[$sellerId] = true;

            $match = DemandMatch::query()->updateOrCreate(
                [
                    'demand_request_id' => $demand->id,
                    'seller_id' => $sellerId,
                ],
                [
                    'product_id' => $product->id,
                    'source' => DemandMatch::SOURCE_SMART_MATCH,
                    'matched_criteria_count' => $candidate['score'],
                    'matched_criteria' => $candidate['criteria'],
                    'status' => DemandMatch::STATUS_NOTIFIED,
                    'agreed_unit_price' => $product->price,
                    'agreed_quantity' => $demand->quantity,
                ],
            );

            $this->notifySellerMatch($demand, $match, $product);
            $createdMatches->push($match->load(['seller', 'product']));
        }

        if ($createdMatches->isNotEmpty() && $demand->status === DemandRequest::STATUS_OPEN) {
            $demand->update(['status' => DemandRequest::STATUS_MATCHED]);
        }

        return $createdMatches;
    }

    /**
     * Return ranked supplier recommendations for a buyer's demand request.
     *
     * @return Collection<int, array{product: Product, score: int, criteria: list<string>}>
     */
    public function recommendedSuppliers(DemandRequest $demand, int $limit = 6): Collection
    {
        return $this->scoreCandidateProducts($demand)
            ->filter(static fn (array $item): bool => $item['score'] >= 1)
            ->unique(static fn (array $item): int => (int) $item['product']->user_id)
            ->take($limit)
            ->values();
    }

    /**
     * Seller accepts a smart-match notification offer.
     */
    public function acceptOffer(DemandMatch $match, User $seller): DemandMatch
    {
        $this->ensureSellerOwnsMatch($match, $seller);

        $match->update([
            'status' => DemandMatch::STATUS_ACCEPTED,
            'agreed_unit_price' => $match->agreed_unit_price ?? $match->product?->price ?? $match->demandRequest->target_price,
            'agreed_quantity' => $match->agreed_quantity ?? $match->demandRequest->quantity,
        ]);

        SenggolNotification::query()->create([
            'user_id' => $match->demandRequest->buyer_id,
            'type' => SenggolNotification::TYPE_OFFER_ACCEPTED,
            'title' => "Supplier {$seller->name} menerima permintaan {$match->demandRequest->commodity}",
            'body' => 'Penawaran awal Rp '.number_format($match->effectiveUnitPrice(), 0, ',', '.')."/{$match->demandRequest->price_unit}. Pilih supplier untuk mulai chat negosiasi.",
            'data' => [
                'demand_request_id' => $match->demand_request_id,
                'demand_match_id' => $match->id,
                'seller_id' => $seller->id,
            ],
        ]);

        return $match->fresh(['demandRequest', 'seller', 'product']);
    }

    /**
     * Seller ignores a smart-match notification offer.
     */
    public function ignoreOffer(DemandMatch $match, User $seller): DemandMatch
    {
        $this->ensureSellerOwnsMatch($match, $seller);

        $match->update(['status' => DemandMatch::STATUS_IGNORED]);

        return $match->fresh();
    }

    /**
     * Active browse-by-demand: Seller manually accepts an open buyer demand request.
     */
    public function acceptDemandManually(DemandRequest $demand, User $seller, ?Product $product = null): DemandMatch
    {
        if ($demand->buyer_id === $seller->id) {
            throw ValidationException::withMessages([
                'demand_request_id' => 'Anda tidak dapat mengambil permintaan milik sendiri.',
            ]);
        }

        if (in_array($demand->status, [DemandRequest::STATUS_CLOSED, DemandRequest::STATUS_CANCELLED], true)) {
            throw ValidationException::withMessages([
                'demand_request_id' => 'Permintaan ini sudah ditutup.',
            ]);
        }

        $criteria = $product !== null ? $this->evaluateCriteria($demand, $product) : [];

        $match = DemandMatch::query()->updateOrCreate(
            [
                'demand_request_id' => $demand->id,
                'seller_id' => $seller->id,
            ],
            [
                'product_id' => $product?->id,
                'source' => DemandMatch::SOURCE_MANUAL_BROWSE,
                'matched_criteria_count' => count($criteria),
                'matched_criteria' => $criteria,
                'status' => DemandMatch::STATUS_ACCEPTED,
                'agreed_unit_price' => $product?->price ?? $demand->target_price,
                'agreed_quantity' => $demand->quantity,
            ],
        );

        if ($demand->status === DemandRequest::STATUS_OPEN) {
            $demand->update(['status' => DemandRequest::STATUS_MATCHED]);
        }

        SenggolNotification::query()->create([
            'user_id' => $demand->buyer_id,
            'type' => SenggolNotification::TYPE_OFFER_ACCEPTED,
            'title' => "Penawaran baru dari {$seller->name} untuk {$demand->commodity}",
            'body' => 'Supplier menawarkan pasokan melalui Browse Demand. Pilih supplier untuk masuk ke chat negosiasi.',
            'data' => [
                'demand_request_id' => $demand->id,
                'demand_match_id' => $match->id,
                'seller_id' => $seller->id,
            ],
        ]);

        return $match->load(['demandRequest', 'seller', 'product']);
    }

    /**
     * Buyer picks a supplier from accepted offers to enter chat & negotiation.
     */
    public function selectSupplier(DemandMatch $match, User $buyer): DemandMatch
    {
        $demand = $match->demandRequest;

        if ($demand->buyer_id !== $buyer->id) {
            throw ValidationException::withMessages([
                'demand_match_id' => 'Hanya pembuat permintaan yang dapat memilih supplier.',
            ]);
        }

        if ($match->status === DemandMatch::STATUS_IGNORED) {
            throw ValidationException::withMessages([
                'demand_match_id' => 'Penawaran ini sudah diabaikan oleh supplier.',
            ]);
        }

        $match->update(['status' => DemandMatch::STATUS_SELECTED]);
        $demand->update(['status' => DemandRequest::STATUS_NEGOTIATING]);

        SenggolNotification::query()->create([
            'user_id' => $match->seller_id,
            'type' => SenggolNotification::TYPE_BUYER_SELECTED,
            'title' => "Buyer {$buyer->name} memilih Anda untuk {$demand->commodity}",
            'body' => 'Masuk ke ruang chat untuk negosiasi harga final, jumlah, diskon, dan pengiriman.',
            'data' => [
                'demand_request_id' => $demand->id,
                'demand_match_id' => $match->id,
                'buyer_id' => $buyer->id,
            ],
        ]);

        return $match->fresh(['demandRequest', 'seller', 'product']);
    }

    /**
     * Evaluate the 4 SenggolSeller criteria between a demand request and a seller product.
     *
     * @return list<string>
     */
    public function evaluateCriteria(DemandRequest $demand, Product $product): array
    {
        $matched = [];

        if ($this->matchesCommodity($demand, $product)) {
            $matched[] = 'commodity';
        }

        if ($this->matchesLocation($demand, $product)) {
            $matched[] = 'location';
        }

        if ($this->matchesPrice($demand, $product)) {
            $matched[] = 'price';
        }

        if ($this->matchesQuantityOrBulk($demand, $product)) {
            $matched[] = 'bulk';
        }

        return $matched;
    }

    /**
     * @return Collection<int, array{product: Product, score: int, criteria: list<string>}>
     */
    private function scoreCandidateProducts(DemandRequest $demand): Collection
    {
        $products = Product::query()
            ->with(['seller', 'category'])
            ->whereNotNull('user_id')
            ->where('user_id', '!=', $demand->buyer_id)
            ->where('stock', '>', 0)
            ->get();

        return $products
            ->map(function (Product $product) use ($demand): array {
                $criteria = $this->evaluateCriteria($demand, $product);

                return [
                    'product' => $product,
                    'score' => count($criteria),
                    'criteria' => $criteria,
                ];
            })
            ->sortByDesc(static fn (array $item): array => [
                $item['score'],
                (float) $item['product']->rating,
            ])
            ->values();
    }

    private function matchesCommodity(DemandRequest $demand, Product $product): bool
    {
        $needle = Str::lower(trim($demand->commodity));
        $haystack = Str::lower($product->name.' '.$product->description);

        if ($needle !== '' && Str::contains($haystack, $needle)) {
            return true;
        }

        return $demand->category_id !== null && $product->category_id === $demand->category_id;
    }

    private function matchesLocation(DemandRequest $demand, Product $product): bool
    {
        $candidateRegions = array_filter([
            $demand->location,
            ...($demand->surrounding_areas ?? []),
        ], static fn (mixed $area): bool => is_string($area) && trim($area) !== '');

        $productArea = Str::lower(trim($product->location.' '.$product->province.' '.($product->seller?->location ?? '')));

        foreach ($candidateRegions as $region) {
            if (Str::contains($productArea, Str::lower(trim($region)))) {
                return true;
            }
        }

        return $demand->province !== null
            && trim($demand->province) !== ''
            && Str::lower(trim($product->province)) === Str::lower(trim($demand->province));
    }

    private function matchesPrice(DemandRequest $demand, Product $product): bool
    {
        $tolerancePercent = (float) config('supplylink.matching.price_tolerance_percent', 10.0);
        $maxAcceptablePrice = (int) round($demand->target_price * (1 + ($tolerancePercent / 100)));

        return $product->price <= $maxAcceptablePrice;
    }

    private function matchesQuantityOrBulk(DemandRequest $demand, Product $product): bool
    {
        if ($demand->is_bulk) {
            $bulkThreshold = $product->bulk_min_qty ?? (int) config('supplylink.matching.bulk_default_min_qty', 100);

            return $product->accepts_bulk || $product->stock >= max($demand->quantity, $bulkThreshold);
        }

        return $product->stock >= $demand->quantity && $product->min_order <= $demand->quantity;
    }

    private function notifySellerMatch(DemandRequest $demand, DemandMatch $match, Product $product): void
    {
        $criteriaLabel = implode(', ', $match->matched_criteria ?? []);

        SenggolNotification::query()->create([
            'user_id' => $match->seller_id,
            'type' => SenggolNotification::TYPE_SENGGOL_MATCH,
            'title' => "SenggolSeller: Permintaan {$demand->commodity} cocok ({$match->matched_criteria_count}/4 kriteria)",
            'body' => "Buyer butuh {$demand->quantity} {$demand->price_unit} di {$demand->location} (target Rp ".number_format($demand->target_price, 0, ',', '.')."/{$demand->price_unit}). Cocok dengan {$product->name} ({$criteriaLabel}).",
            'data' => [
                'demand_request_id' => $demand->id,
                'demand_match_id' => $match->id,
                'matched_criteria' => $match->matched_criteria,
                'matched_criteria_count' => $match->matched_criteria_count,
            ],
        ]);
    }

    private function ensureSellerOwnsMatch(DemandMatch $match, User $seller): void
    {
        if ($match->seller_id !== $seller->id) {
            throw ValidationException::withMessages([
                'demand_match_id' => 'Anda tidak memiliki akses ke penawaran ini.',
            ]);
        }
    }
}
