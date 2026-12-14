<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <url>
        <loc>{{ route('catalog.index') }}</loc>
    </url>
    @foreach ($products as $product)
        <url>
            <loc>{{ route('products.show', ['product' => $product->seoSlug()]) }}</loc>
            <lastmod>{{ $product->updated_at?->toAtomString() }}</lastmod>
        </url>
    @endforeach
</urlset>
