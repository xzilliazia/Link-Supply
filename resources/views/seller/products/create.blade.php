@extends('layouts.marketplace')

@section('title', 'Tambah Produk Seller')

@section('breadcrumbs')
    <span class="mx-2 text-gray-400">/</span>
    <a href="{{ route('seller.products.index') }}">Produk Saya</a>
    <span class="mx-2 text-gray-400">/</span>
    <span>Tambah Produk</span>
@endsection

@section('content')
    <section class="mx-auto max-w-3xl rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-8">
        <p class="text-xs font-bold uppercase tracking-wider text-emerald-700">Seller center</p>
        <h1 class="mt-1 text-2xl font-extrabold text-gray-900">Tambah Produk</h1>
        <p class="mt-2 text-sm text-gray-500">Produk akan disimpan dengan akun seller {{ auth()->user()->name }} sebagai pemilik.</p>

        <form method="POST" action="{{ route('seller.products.store') }}" class="mt-6 space-y-4">
            @csrf
            <label class="block text-sm font-semibold text-gray-700">Nama produk
                <input name="name" value="{{ old('name') }}" maxlength="200" required class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 font-normal focus:border-emerald-600 focus:outline-none">
                @error('name')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
            </label>

            <label class="block text-sm font-semibold text-gray-700">Kategori
                <select name="category_id" required class="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 font-normal focus:border-emerald-600 focus:outline-none">
                    <option value="">Pilih kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) old('category_id') === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                @error('category_id')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
            </label>

            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block text-sm font-semibold text-gray-700">Harga
                    <input type="number" name="price" value="{{ old('price') }}" min="100" step="1" required class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 font-normal focus:border-emerald-600 focus:outline-none">
                    @error('price')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="block text-sm font-semibold text-gray-700">Satuan harga
                    <input name="price_unit" value="{{ old('price_unit', 'kg') }}" maxlength="20" required class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 font-normal focus:border-emerald-600 focus:outline-none">
                    @error('price_unit')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="block text-sm font-semibold text-gray-700">Minimum pemesanan
                    <input type="number" name="min_order" value="{{ old('min_order', 1) }}" min="1" required class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 font-normal focus:border-emerald-600 focus:outline-none">
                    @error('min_order')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="block text-sm font-semibold text-gray-700">Satuan minimum
                    <input name="min_order_unit" value="{{ old('min_order_unit', 'kg') }}" maxlength="20" required class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 font-normal focus:border-emerald-600 focus:outline-none">
                    @error('min_order_unit')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="block text-sm font-semibold text-gray-700">Stok tersedia
                    <input type="number" name="stock" value="{{ old('stock', 0) }}" min="0" required class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 font-normal focus:border-emerald-600 focus:outline-none">
                    @error('stock')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="block text-sm font-semibold text-gray-700">Satuan stok
                    <input name="stock_unit" value="{{ old('stock_unit', 'kg') }}" maxlength="20" required class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 font-normal focus:border-emerald-600 focus:outline-none">
                    @error('stock_unit')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="block text-sm font-semibold text-gray-700">Kota / kabupaten
                    <input name="location" value="{{ old('location', auth()->user()->location) }}" maxlength="150" required class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 font-normal focus:border-emerald-600 focus:outline-none">
                    @error('location')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="block text-sm font-semibold text-gray-700">Provinsi
                    <input name="province" value="{{ old('province', auth()->user()->province) }}" maxlength="100" required class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 font-normal focus:border-emerald-600 focus:outline-none">
                    @error('province')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
            </div>

            <label class="block text-sm font-semibold text-gray-700">Deskripsi
                <textarea name="description" rows="5" maxlength="2000" required class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 font-normal focus:border-emerald-600 focus:outline-none">{{ old('description') }}</textarea>
                @error('description')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
            </label>

            <label class="flex items-center gap-2 text-sm font-medium text-gray-700">
                <input type="checkbox" name="accepts_bulk" value="1" @checked(old('accepts_bulk')) class="rounded border-gray-300 text-emerald-700 focus:ring-emerald-600">
                Menerima pembelian grosir
            </label>
            <label class="block text-sm font-semibold text-gray-700">Minimum grosir (opsional)
                <input type="number" name="bulk_min_qty" value="{{ old('bulk_min_qty') }}" min="1" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 font-normal focus:border-emerald-600 focus:outline-none">
                @error('bulk_min_qty')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
            </label>

            <div class="flex flex-wrap gap-3 pt-2">
                <button type="submit" class="rounded-lg bg-primary px-5 py-2.5 text-sm font-bold text-white hover:bg-primary-dark">Simpan Produk</button>
                <a href="{{ route('seller.products.index') }}" class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">Kembali</a>
            </div>
        </form>
    </section>
@endsection
