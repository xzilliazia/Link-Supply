<?php

namespace App\Http\Controllers;

use App\Models\BuyerSubscription;
use App\Services\MarketAnalyticsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class SubscriptionController extends Controller
{
    public function index(Request $request, MarketAnalyticsService $analytics): View|JsonResponse
    {
        $user = $request->user()->load('activeSubscription');
        $plans = config('supplylink.subscription_plans', []);
        $isSubscribed = $user->hasActiveSubscription();

        $marketAnalytics = $isSubscribed ? $analytics->summary() : null;
        $premiumSuppliers = $isSubscribed ? $analytics->premiumSuppliers() : collect();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => [
                    'role' => $user->role,
                    'eligible' => $user->isBuyer(),
                    'active_subscription' => $user->activeSubscription,
                    'plans' => $plans,
                    'analytics' => $marketAnalytics,
                    'premium_suppliers' => $premiumSuppliers,
                ],
            ]);
        }

        return view('subscription.index', [
            'user' => $user,
            'plans' => $plans,
            'isSubscribed' => $isSubscribed,
            'activeSubscription' => $user->activeSubscription,
            'marketAnalytics' => $marketAnalytics,
            'premiumSuppliers' => $premiumSuppliers,
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();

        if (! $user->isBuyer()) {
            $message = 'Subscription hanya tersedia untuk akun Buyer (Restoran, Distributor, Pedagang Besar).';

            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $message], 403);
            }

            return redirect()->route('subscription.index')->with('error', $message);
        }

        $plans = config('supplylink.subscription_plans', []);
        $validated = $request->validate([
            'plan' => ['required', 'string', Rule::in(array_keys($plans))],
        ]);

        $planConfig = $plans[$validated['plan']];

        BuyerSubscription::query()
            ->where('user_id', $user->id)
            ->where('status', BuyerSubscription::STATUS_ACTIVE)
            ->update(['status' => BuyerSubscription::STATUS_CANCELLED]);

        $subscription = BuyerSubscription::query()->create([
            'user_id' => $user->id,
            'plan' => $validated['plan'],
            'status' => BuyerSubscription::STATUS_ACTIVE,
            'monthly_price' => $planConfig['monthly_price'],
            'starts_at' => now(),
            'expires_at' => now()->addDays(30),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Berlangganan {$planConfig['name']} berhasil diaktifkan.",
                'data' => $subscription,
            ], 201);
        }

        return redirect()
            ->route('subscription.index')
            ->with('status', "{$planConfig['name']} aktif! Akses Supplier Premium & Analytics Harga Pasar terbuka.");
    }

    public function analytics(Request $request, MarketAnalyticsService $analytics): JsonResponse
    {
        $user = $request->user()->load('activeSubscription');

        if (! $user->hasActiveSubscription()) {
            return response()->json([
                'success' => false,
                'message' => 'Fitur Analytics Harga Pasar & Supplier Premium khusus Buyer berlangganan.',
            ], 403);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'analytics' => $analytics->summary(),
                'premium_suppliers' => $analytics->premiumSuppliers(),
            ],
        ]);
    }
}
