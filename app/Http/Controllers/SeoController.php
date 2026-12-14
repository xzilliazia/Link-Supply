<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Response;

final class SeoController extends Controller
{
    public function robots(): Response
    {
        return response(
            "User-agent: *\nAllow: /\nSitemap: ".route('sitemap')."\n",
            200,
            ['Content-Type' => 'text/plain; charset=UTF-8'],
        );
    }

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
