<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductIndexRequest;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Services\ProductCatalog;
use App\Services\ProductImageStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class ProductsApiController extends Controller
{
    /**
     * Return a JSON collection of all products, with optional filtering.
     *
     * Query parameters:
     *   - category (string) — filter by category slug
     *   - search   (string) — partial match on name, description, or location
     *   - province (string) — filter by province name
     */
    public function index(ProductIndexRequest $request, ProductCatalog $catalog): AnonymousResourceCollection
    {
        $products = $catalog->search($request->validated());

        return ProductResource::collection($products)
            ->additional([
                'success' => true,
                'message' => 'Katalog produk berhasil dimuat.',
            ]);
    }

    public function show(Product $product): ProductResource
    {
        return (new ProductResource($product->load(['category', 'seller'])))
            ->additional([
                'success' => true,
                'message' => 'Produk berhasil dimuat.',
            ]);
    }

    public function store(StoreProductRequest $request, ProductImageStorage $images): JsonResponse
    {
        $product = Product::query()->create($request->validatedProductData($images))->load(['category', 'seller']);

        return (new ProductResource($product))
            ->additional([
                'success' => true,
                'message' => 'Produk berhasil dibuat.',
            ])
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateProductRequest $request, Product $product, ProductImageStorage $images): ProductResource
    {
        $product->update($request->validatedProductData($images));

        return (new ProductResource($product->load(['category', 'seller'])))
            ->additional([
                'success' => true,
                'message' => 'Produk berhasil diperbarui.',
            ]);
    }

    public function destroy(Product $product): JsonResponse
    {
        if ($product->orderItems()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Produk yang sudah tercatat dalam pesanan tidak dapat dihapus.',
            ], 409);
        }

        $product->delete();

        return response()->json([
            'success' => true,
            'message' => 'Produk berhasil dihapus.',
            'data' => null,
        ]);
    }
}
