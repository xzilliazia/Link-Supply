<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\JsonResponse;

class CategoriesApiController extends Controller
{
    public function index(): JsonResponse
    {
        $categories = Category::query()
            ->orderBy('name')
            ->get()
            ->map(static fn (Category $category): array => [
                'id' => $category->slug,
                'label' => $category->name,
                'icon' => $category->icon ?? 'category',
            ]);

        return response()->json([
            'success' => true,
            'message' => 'Kategori berhasil dimuat.',
            'data' => $categories,
        ]);
    }
}
