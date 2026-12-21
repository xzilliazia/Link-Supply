<?php

namespace App\Http\Controllers;

use App\Actions\CancelOrderAction;
use App\Actions\CreateOrderAction;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\LogisticsPartner;
use App\Models\Order;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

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
                'tracking_url' => route('orders.show', $order->order_number),
            ])
            ->response()
            ->setStatusCode(201);
    }

    public function showOrder(Request $request, string $orderNumber): View
    {
        $order = Order::query()
            ->with(['items', 'logisticsPartner', 'instantPayTransactions'])
            ->where('order_number', $orderNumber)
            ->whereBelongsTo($request->user(), 'buyer')
            ->firstOrFail();

        return view('orders.show', ['order' => $order]);
    }

    public function orders(Request $request): View
    {
        $orders = Order::query()
            ->with(['logisticsPartner'])
            ->whereBelongsTo($request->user(), 'buyer')
            ->latest()
            ->paginate(10);

        return view('orders.index', ['orders' => $orders]);
    }

    public function cancelOrder(Request $request, string $orderNumber, CancelOrderAction $action): RedirectResponse
    {
        $order = Order::query()
            ->where('order_number', $orderNumber)
            ->whereBelongsTo($request->user(), 'buyer')
            ->firstOrFail();

        try {
            $action->execute($order);
        } catch (ConflictHttpException $exception) {
            return redirect()
                ->route('orders.show', $order->order_number)
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('orders.show', $order->order_number)
            ->with('status', 'Pesanan berhasil dibatalkan dan stok barang telah dikembalikan.');
    }
}
