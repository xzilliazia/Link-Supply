<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Response;

final class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $products = Product::query()
            ->select(['id', 'name', 'updated_at'])
            ->orderBy('id')
            ->get();

        return response()
            ->view('sitemap', ['products' => $products])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
