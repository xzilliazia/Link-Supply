<?php

namespace App\Http\Controllers;

use App\Actions\CreateOrderAction;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\LogisticsPartner;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;

final class CheckoutController extends Controller
{
    /**
     * Display the checkout page.
     */
    public function index(): View
    {
        return view('payment', [
            'logisticsPartners' => LogisticsPartner::query()
                ->where('is_active', true)
                ->orderByDesc('is_default')
                ->orderByDesc('is_sponsored')
                ->get(),
            'defaultFeeRate' => (float) config('supplylink.transaction_fee.default_rate', 2.0),
        ]);
    }

    /**
     * Process a new order.
     *
     * Validates cart items, checks stock, deducts inventory,
     * and creates Order + OrderItem records via CreateOrderAction.
     */
    public function store(StoreOrderRequest $request, CreateOrderAction $action): JsonResponse
    {
        $payload = $request->validated();
        if ($request->user() !== null) {
            $payload['user_id'] = $request->user()->id;
        }

        $order = $action->execute($payload);

        return (new OrderResource($order))
            ->additional([
                'success' => true,
                'message' => 'Pesanan berhasil dibuat.',
            ])
            ->response()
            ->setStatusCode(201);
    }
}
