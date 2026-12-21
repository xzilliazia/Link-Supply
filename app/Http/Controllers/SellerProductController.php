<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSellerProductRequest;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

final class SellerProductController extends Controller
{
    public function store(StoreSellerProductRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();

        $product = Product::query()->create([
            'user_id' => $request->user()->id,
            'category_id' => $validated['category_id'],
            'name' => $validated['name'],
            'price' => $validated['price'],
            'price_unit' => $validated['price_unit'],
            'min_order' => $validated['min_order'],
            'min_order_unit' => $validated['min_order_unit'],
            'stock' => $validated['stock'],
            'stock_unit' => $validated['stock_unit'],
            'location' => $validated['location'],
            'province' => $validated['province'],
            'accepts_bulk' => (bool) ($validated['accepts_bulk'] ?? false),
            'bulk_min_qty' => $validated['bulk_min_qty'] ?? null,
            'is_premium' => (bool) $request->user()->is_premium_supplier,
            'rating' => 5.0,
            'sold_count' => '0',
            'image' => '/assets/images/pexels-shvets-production-8900041.jpg',
            'description' => $validated['description'],
        ])->load('category');

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Listing produk supplier berhasil diterbitkan.',
                'data' => $product,
            ], 201);
        }

        return redirect()
            ->route('senggol.index')
            ->with('status', "Produk {$product->name} tayang di katalog & aktif untuk pencocokan SenggolSeller!");
    }
}
