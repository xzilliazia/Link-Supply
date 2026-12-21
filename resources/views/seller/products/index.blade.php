@extends('layouts.marketplace')

@section('title', 'Produk Seller Saya')

@section('breadcrumbs')
    <span class="mx-2 text-gray-400">/</span>
    <span>Produk Seller</span>
@endsection

@section('content')
    <section class="mx-auto max-w-5xl rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-8">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-emerald-700">Seller center</p>
                <h1 class="mt-1 text-2xl font-extrabold text-gray-900">Produk Saya</h1>
                <p class="mt-2 text-sm text-gray-500">Produk yang Anda tambahkan akan tercatat atas akun seller ini.</p>
            </div>
            <a href="{{ route('seller.products.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-bold text-white hover:bg-primary-dark">
                <span class="material-symbols-outlined text-lg">add</span>Tambah Produk
            </a>
        </div>

        @if ($products->isEmpty())
            <div class="mt-6 rounded-xl border border-dashed border-gray-300 bg-gray-50 p-8 text-center">
                <span class="material-symbols-outlined text-4xl text-gray-400">inventory_2</span>
                <p class="mt-2 font-semibold text-gray-700">Belum ada produk.</p>
                <p class="mt-1 text-sm text-gray-500">Tambahkan produk pertama agar tampil di katalog.</p>
            </div>
        @else
            <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($products as $product)
                    <article class="overflow-hidden rounded-xl border border-gray-200">
                        <img src="{{ $product->optimizedImageUrl() }}" alt="{{ $product->name }}" class="h-40 w-full object-cover" loading="lazy">
                        <div class="space-y-2 p-4">
                            <p class="text-xs font-semibold text-emerald-700">{{ $product->category->name }}</p>
                            <h2 class="font-bold text-gray-900">{{ $product->name }}</h2>
                            <p class="text-sm font-extrabold text-gray-900">Rp {{ number_format($product->price, 0, ',', '.') }} / {{ $product->price_unit }}</p>
                            <p class="text-xs text-gray-500">Stok {{ number_format($product->stock, 0, ',', '.') }} {{ $product->stock_unit }} · {{ $product->location }}, {{ $product->province }}</p>
                            <a href="{{ route('products.show', $product->seoSlug()) }}" class="inline-flex pt-1 text-xs font-bold text-primary hover:underline">Lihat di katalog</a>
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="mt-5">{{ $products->links() }}</div>
        @endif
    </section>
@endsection
