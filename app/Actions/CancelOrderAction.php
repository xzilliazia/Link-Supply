<?php

namespace App\Actions;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

final class CancelOrderAction
{
    public function execute(Order $order): Order
    {
        return DB::transaction(function () use ($order): Order {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($lockedOrder->status !== 'pending' || $lockedOrder->instantPayTransactions()->whereNotNull('paid_at')->exists()) {
                throw new ConflictHttpException('Pesanan ini sudah dibayar atau diproses sehingga tidak dapat dibatalkan.');
            }

            $items = $lockedOrder->items()->get();
            $products = Product::query()
                ->whereIn('id', $items->pluck('product_id')->unique())
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($items->groupBy('product_id') as $productId => $productItems) {
                $products->get($productId)?->increment('stock', $productItems->sum('quantity'));
            }

            $lockedOrder->update([
                'status' => 'cancelled',
                'shipping_status' => 'cancelled',
            ]);

            return $lockedOrder->fresh(['items', 'instantPayTransactions']);
        });
    }
}
