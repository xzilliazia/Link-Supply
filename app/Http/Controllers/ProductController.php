<?php

namespace App\Http\Controllers;

use App\Http\Resources\ProductResource;
use App\Services\ProductCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

final class ProductController extends Controller
{
    /**
     * Display the product detail page.
     *
     * Resolves the product manually so we can render our own branded 404 view
     * rather than Laravel's generic error page when a product is not found.
     */
    public function show(string $product, ProductCatalog $catalog): Response|RedirectResponse
    {
        $productId = (int) explode('-', $product, 2)[0];
        $found = $catalog->findById($productId);

        if ($found !== null && $product !== $found->seoSlug()) {
            return redirect()->route('products.show', ['product' => $found->seoSlug()], 301);
        }

        $productData = $found ? (new ProductResource($found))->resolve() : null;

        return response()->view('product', [
            'product' => $found,
            'productData' => $productData,
        ], $found === null ? 404 : 200);
    }
}
