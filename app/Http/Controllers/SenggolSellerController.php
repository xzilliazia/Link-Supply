<?php

namespace App\Http\Controllers;

use App\Actions\CloseDealAction;
use App\Http\Requests\CloseDealRequest;
use App\Http\Requests\StoreDemandRequest;
use App\Http\Resources\OrderResource;
use App\Models\Category;
use App\Models\DealMessage;
use App\Models\DemandMatch;
use App\Models\DemandRequest;
use App\Models\LogisticsPartner;
use App\Models\Product;
use App\Services\PlatformFeeCalculator;
use App\Services\SenggolMatchingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class SenggolSellerController extends Controller
{
    public function index(Request $request, SenggolMatchingService $matching): View|JsonResponse
    {
        $user = $request->user();

        $myDemands = DemandRequest::query()
            ->with(['category', 'matches.seller', 'matches.product'])
            ->where('buyer_id', $user->id)
            ->latest()
            ->get();

        $recommendationsByDemand = [];
        foreach ($myDemands as $demand) {
            if ($demand->status !== DemandRequest::STATUS_CLOSED) {
                $recommendationsByDemand[$demand->id] = $matching->recommendedSuppliers($demand, 4);
            }
        }

        $incomingMatches = DemandMatch::query()
            ->with(['demandRequest.buyer', 'demandRequest.category', 'product'])
            ->where('seller_id', $user->id)
            ->latest()
            ->get();

        $openDemands = DemandRequest::query()
            ->with(['buyer', 'category', 'matches' => static fn ($query) => $query->where('seller_id', $user->id)])
            ->where('buyer_id', '!=', $user->id)
            ->whereIn('status', [DemandRequest::STATUS_OPEN, DemandRequest::STATUS_MATCHED])
            ->latest()
            ->get();

        $myProducts = Product::query()
            ->with('category')
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => [
                    'my_demands' => $myDemands,
                    'incoming_matches' => $incomingMatches,
                    'open_demands' => $openDemands,
                ],
            ]);
        }

        return view('senggol.index', [
            'user' => $user,
            'categories' => Category::query()->orderBy('name')->get(),
            'myDemands' => $myDemands,
            'recommendationsByDemand' => $recommendationsByDemand,
            'incomingMatches' => $incomingMatches,
            'openDemands' => $openDemands,
            'myProducts' => $myProducts,
        ]);
    }

    public function storeDemand(StoreDemandRequest $request, SenggolMatchingService $matching): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();

        $demand = DemandRequest::query()->create([
            'buyer_id' => $request->user()->id,
            'category_id' => $validated['category_id'] ?? null,
            'commodity' => $validated['commodity'],
            'location' => $validated['location'],
            'surrounding_areas' => $request->normalizedSurroundingAreas(),
            'province' => $validated['province'] ?? null,
            'target_price' => $validated['target_price'],
            'price_unit' => $validated['price_unit'] ?? 'kg',
            'quantity' => $validated['quantity'],
            'is_bulk' => (bool) ($validated['is_bulk'] ?? ($validated['quantity'] >= (int) config('supplylink.matching.bulk_default_min_qty', 100))),
            'notes' => $validated['notes'] ?? null,
            'status' => DemandRequest::STATUS_OPEN,
        ]);

        $matches = $matching->matchAndNotify($demand);
        $recommendations = $matching->recommendedSuppliers($demand, 5);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Permintaan dibuat. {$matches->count()} supplier cocok telah disenggol.",
                'data' => [
                    'demand' => $demand->fresh(['matches.seller', 'matches.product']),
                    'notified_matches_count' => $matches->count(),
                    'recommendations' => $recommendations->map(static fn (array $item): array => [
                        'product_id' => $item['product']->id,
                        'product_name' => $item['product']->name,
                        'seller_id' => $item['product']->user_id,
                        'seller_name' => $item['product']->seller?->name,
                        'price' => $item['product']->price,
                        'location' => $item['product']->location,
                        'score' => $item['score'],
                        'criteria' => $item['criteria'],
                    ])->all(),
                ],
            ], 201);
        }

        return redirect()
            ->route('senggol.index')
            ->with('status', "Demand {$demand->commodity} diposting! {$matches->count()} supplier cocok langsung menerima notifikasi SenggolSeller.");
    }

    public function acceptOffer(Request $request, DemandMatch $match, SenggolMatchingService $matching): RedirectResponse|JsonResponse
    {
        $match->load(['demandRequest', 'product']);
        $updated = $matching->acceptOffer($match, $request->user());

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Penawaran diterima. Menunggu buyer memilih supplier.',
                'data' => $updated,
            ]);
        }

        return redirect()
            ->route('senggol.index')
            ->with('status', 'Penawaran berhasil diterima! Buyer telah diberi notifikasi.');
    }

    public function ignoreOffer(Request $request, DemandMatch $match, SenggolMatchingService $matching): RedirectResponse|JsonResponse
    {
        $updated = $matching->ignoreOffer($match, $request->user());

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Penawaran diabaikan.',
                'data' => $updated,
            ]);
        }

        return redirect()
            ->route('senggol.index')
            ->with('status', 'Penawaran diabaikan.');
    }

    public function acceptDemand(Request $request, DemandRequest $demand, SenggolMatchingService $matching): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
        ]);

        $product = null;
        if (! empty($validated['product_id'])) {
            $product = Product::query()
                ->where('id', $validated['product_id'])
                ->where('user_id', $request->user()->id)
                ->first();
        }

        $match = $matching->acceptDemandManually($demand, $request->user(), $product);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Permintaan buyer berhasil diambil secara manual.',
                'data' => $match,
            ], 201);
        }

        return redirect()
            ->route('senggol.matches.show', $match)
            ->with('status', 'Anda berhasil mengajukan penawaran pada permintaan buyer!');
    }

    public function selectSupplier(Request $request, DemandMatch $match, SenggolMatchingService $matching): RedirectResponse|JsonResponse
    {
        $match->load('demandRequest');
        $updated = $matching->selectSupplier($match, $request->user());

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Supplier dipilih. Ruang chat negosiasi dibuka.',
                'data' => $updated,
            ]);
        }

        return redirect()
            ->route('senggol.matches.show', $updated)
            ->with('status', 'Supplier dipilih! Mulai negosiasi di ruang chat.');
    }

    public function showMatch(Request $request, DemandMatch $match, PlatformFeeCalculator $feeCalculator): View|JsonResponse
    {
        $match->load([
            'demandRequest.buyer',
            'demandRequest.category',
            'seller',
            'product',
            'logisticsPartner',
            'order.items',
            'messages.sender',
        ]);

        abort_unless($match->isParticipant($request->user()), 403);

        $logisticsPartners = LogisticsPartner::query()
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderByDesc('is_sponsored')
            ->get();

        $selectedLogistics = $match->logisticsPartner ?? $logisticsPartners->first();
        $subtotal = $match->effectiveUnitPrice() * $match->effectiveQuantity();
        $pricing = $feeCalculator->calculate($subtotal, $selectedLogistics);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => [
                    'match' => $match,
                    'pricing' => $pricing,
                    'logistics_partners' => $logisticsPartners,
                ],
            ]);
        }

        return view('senggol.deal', [
            'match' => $match,
            'user' => $request->user(),
            'logisticsPartners' => $logisticsPartners,
            'selectedLogistics' => $selectedLogistics,
            'pricing' => $pricing,
            'paymentMethods' => config('supplylink.payment_methods', []),
        ]);
    }

    public function sendMessage(Request $request, DemandMatch $match): RedirectResponse|JsonResponse
    {
        $match->load('demandRequest');
        abort_unless($match->isParticipant($request->user()), 403);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
            'proposed_unit_price' => ['nullable', 'integer', 'min:100'],
            'proposed_quantity' => ['nullable', 'integer', 'min:1'],
        ]);

        $message = DealMessage::query()->create([
            'demand_match_id' => $match->id,
            'sender_id' => $request->user()->id,
            'body' => $validated['body'],
            'proposed_unit_price' => $validated['proposed_unit_price'] ?? null,
            'proposed_quantity' => $validated['proposed_quantity'] ?? null,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Pesan terkirim.',
                'data' => $message->load('sender'),
            ], 201);
        }

        return redirect()->route('senggol.matches.show', $match);
    }

    public function updateAgreement(Request $request, DemandMatch $match): RedirectResponse|JsonResponse
    {
        $match->load('demandRequest');
        $user = $request->user();
        abort_unless($match->isParticipant($user), 403);

        $isSeller = $match->seller_id === $user->id;
        $rules = [
            'agreed_quantity' => ['required', 'integer', 'min:1'],
            'logistics_partner_id' => ['nullable', 'integer', 'exists:logistics_partners,id'],
            'shipping_notes' => ['nullable', 'string', 'max:500'],
        ];

        // Seller can set final unit price and apply discount during negotiation.
        if ($isSeller) {
            $rules['agreed_unit_price'] = ['required', 'integer', 'min:100'];
            $rules['discount_amount'] = ['nullable', 'integer', 'min:0'];
        } else {
            $rules['agreed_unit_price'] = ['nullable', 'integer', 'min:100'];
        }

        $validated = $request->validate($rules);

        $updatePayload = [
            'agreed_quantity' => $validated['agreed_quantity'],
            'logistics_partner_id' => $validated['logistics_partner_id'] ?? $match->logistics_partner_id,
            'shipping_notes' => $validated['shipping_notes'] ?? $match->shipping_notes,
        ];

        if ($isSeller) {
            $updatePayload['agreed_unit_price'] = $validated['agreed_unit_price'];
            $updatePayload['discount_amount'] = (int) ($validated['discount_amount'] ?? 0);
            $updatePayload['seller_confirmed_at'] = now();
        } else {
            if (! empty($validated['agreed_unit_price'])) {
                $updatePayload['agreed_unit_price'] = $validated['agreed_unit_price'];
            }
            $updatePayload['buyer_confirmed_at'] = now();
        }

        if ($match->status !== DemandMatch::STATUS_CLOSED) {
            $updatePayload['status'] = DemandMatch::STATUS_AGREED;
        }

        $match->update($updatePayload);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Kesepakatan negosiasi diperbarui.',
                'data' => $match->fresh(['logisticsPartner']),
            ]);
        }

        return redirect()
            ->route('senggol.matches.show', $match)
            ->with('status', 'Kesepakatan harga, diskon, jumlah, dan pengiriman diperbarui!');
    }

    public function closeDeal(CloseDealRequest $request, DemandMatch $match, CloseDealAction $action): RedirectResponse|JsonResponse
    {
        $order = $action->execute($match, $request->user(), $request->validated());

        if ($request->expectsJson()) {
            return (new OrderResource($order))
                ->additional([
                    'success' => true,
                    'message' => 'Deal berhasil ditutup dan pesanan dibuat.',
                ])
                ->response()
                ->setStatusCode(201);
        }

        return redirect()
            ->route('senggol.matches.show', $match)
            ->with('status', "Order {$order->order_number} berhasil dibuat! Total akhir Rp ".number_format($order->total, 0, ',', '.')." (sudah termasuk fee platform {$order->platform_fee_rate}%).");
    }
}
