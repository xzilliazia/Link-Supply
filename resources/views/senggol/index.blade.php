@extends('layouts.marketplace')

@section('title', 'SenggolSeller')

@section('breadcrumbs')
    <span class="material-symbols-outlined" aria-hidden="true">chevron_right</span>
    <span aria-current="page">SenggolSeller</span>
@endsection

@section('content')
    <div class="mp-header">
        <div>
            <h1 class="mp-title">SenggolSeller</h1>
            <p class="mp-subtitle">Cocokkan permintaan buyer dan stok supplier secara otomatis (≥ 3 kriteria cocok).</p>
        </div>
    </div>

    <div class="mp-grid-2">
        <div class="mp-stack">
            <section class="mp-card">
                <h2 class="mp-card__title">Cari Supplier</h2>
                <form method="POST" action="{{ route('senggol.demands.store') }}" class="mp-form">
                    @csrf
                    <div>
                        <label for="commodity" class="mp-label">Komoditas</label>
                        <input id="commodity" name="commodity" type="text" required value="{{ old('commodity') }}" placeholder="Udang, Beras, Cabai" class="mp-input">
                    </div>

                    <div class="mp-field-row">
                        <div>
                            <label for="category_id" class="mp-label">Kategori</label>
                            <select id="category_id" name="category_id" class="mp-input">
                                <option value="">Semua</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="location" class="mp-label">Daerah</label>
                            <input id="location" name="location" type="text" required value="{{ old('location', $user->location) }}" placeholder="Sidoarjo" class="mp-input">
                        </div>
                    </div>

                    <div class="mp-field-row">
                        <div>
                            <label for="surrounding_areas_text" class="mp-label">Area Sekitar</label>
                            <input id="surrounding_areas_text" name="surrounding_areas_text" type="text" value="{{ old('surrounding_areas_text') }}" placeholder="Surabaya, Mojokerto" class="mp-input">
                        </div>
                        <div>
                            <label for="province" class="mp-label">Provinsi</label>
                            <input id="province" name="province" type="text" value="{{ old('province', $user->province) }}" placeholder="Jawa Timur" class="mp-input">
                        </div>
                    </div>

                    <div class="mp-field-row is-3">
                        <div>
                            <label for="target_price" class="mp-label">Target Harga</label>
                            <input id="target_price" name="target_price" type="number" min="100" required value="{{ old('target_price', 50000) }}" class="mp-input">
                        </div>
                        <div>
                            <label for="quantity" class="mp-label">Jumlah</label>
                            <input id="quantity" name="quantity" type="number" min="1" required value="{{ old('quantity', 150) }}" class="mp-input">
                        </div>
                        <div>
                            <label for="price_unit" class="mp-label">Satuan</label>
                            <input id="price_unit" name="price_unit" type="text" value="{{ old('price_unit', 'kg') }}" class="mp-input">
                        </div>
                    </div>

                    <label class="inline-flex items-center gap-2 text-xs font-semibold cursor-pointer">
                        <input type="checkbox" name="is_bulk" value="1" @checked(old('is_bulk', true))>
                        <span>Pesanan Bulk</span>
                    </label>

                    <div>
                        <label for="notes" class="mp-label">Catatan (opsional)</label>
                        <textarea id="notes" name="notes" rows="2" placeholder="Kualitas atau jadwal kirim" class="mp-input">{{ old('notes') }}</textarea>
                    </div>

                    <button type="submit" class="mp-btn mp-btn--full">Senggol Supplier</button>
                </form>
            </section>

            @if ($user->isSeller())
                <section class="mp-card">
                    <h2 class="mp-card__title">Upload Produk</h2>
                    <form method="POST" action="{{ route('seller.products.store') }}" class="mp-form">
                        @csrf
                        <div class="mp-field-row">
                            <div>
                                <label class="mp-label">Nama Produk</label>
                                <input name="name" type="text" required placeholder="Udang Tambak" class="mp-input">
                            </div>
                            <div>
                                <label class="mp-label">Kategori</label>
                                <select name="category_id" required class="mp-input">
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="mp-field-row is-3">
                            <div>
                                <label class="mp-label">Harga (Rp)</label>
                                <input name="price" type="number" min="100" required value="52000" class="mp-input">
                                <input type="hidden" name="price_unit" value="kg">
                            </div>
                            <div>
                                <label class="mp-label">Stok</label>
                                <input name="stock" type="number" min="0" required value="500" class="mp-input">
                                <input type="hidden" name="stock_unit" value="kg">
                            </div>
                            <div>
                                <label class="mp-label">Min. Order</label>
                                <input name="min_order" type="number" min="1" required value="10" class="mp-input">
                                <input type="hidden" name="min_order_unit" value="kg">
                            </div>
                        </div>

                        <div class="mp-field-row">
                            <input name="location" type="text" required value="{{ $user->location ?? 'Sidoarjo' }}" placeholder="Kota" class="mp-input">
                            <input name="province" type="text" required value="{{ $user->province ?? 'Jawa Timur' }}" placeholder="Provinsi" class="mp-input">
                        </div>

                        <div class="flex items-center gap-3">
                            <label class="inline-flex items-center gap-2 text-xs font-semibold cursor-pointer">
                                <input type="checkbox" name="accepts_bulk" value="1" checked>
                                <span>Open Bulk</span>
                            </label>
                            <input name="bulk_min_qty" type="number" min="1" value="100" placeholder="Min bulk" class="mp-input" style="max-width: 110px;">
                        </div>

                        <textarea name="description" rows="2" required placeholder="Deskripsi singkat produk" class="mp-input"></textarea>
                        <button type="submit" class="mp-btn mp-btn--full">Simpan Produk</button>
                    </form>
                </section>
            @endif
        </div>

        <div class="mp-stack">
            <section class="mp-card">
                <h2 class="mp-card__title">Permintaan Saya</h2>
                <div class="mp-form">
                    @forelse ($myDemands as $demand)
                        <div class="mp-item">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <strong class="text-sm">{{ $demand->commodity }} · {{ number_format($demand->quantity, 0, ',', '.') }} {{ $demand->price_unit }}</strong>
                                    <p class="text-xs text-gray-500">
                                        {{ $demand->location }} · Rp {{ number_format($demand->target_price, 0, ',', '.') }}/{{ $demand->price_unit }}
                                        @if ($demand->is_bulk) · Bulk @endif
                                    </p>
                                </div>
                                <span class="mp-badge">{{ $demand->status }}</span>
                            </div>

                            @if ($demand->matches->isNotEmpty())
                                <div class="mt-3 mp-form">
                                    @foreach ($demand->matches as $match)
                                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs">
                                            <div>
                                                <strong>{{ $match->seller->name }}</strong>
                                                <span class="text-gray-500">· {{ $match->matched_criteria_count }}/4 cocok · Rp {{ number_format($match->effectiveUnitPrice(), 0, ',', '.') }}</span>
                                            </div>
                                            @if (in_array($match->status, ['accepted', 'notified'], true))
                                                <form method="POST" action="{{ route('senggol.matches.select', $match) }}">
                                                    @csrf
                                                    <button type="submit" class="mp-btn mp-btn--sm">Pilih & Chat</button>
                                                </form>
                                            @elseif (in_array($match->status, ['selected', 'agreed', 'closed'], true))
                                                <a href="{{ route('senggol.matches.show', $match) }}" class="mp-btn mp-btn--sm">Buka Chat</a>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            @if (! empty($recommendationsByDemand[$demand->id]) && $recommendationsByDemand[$demand->id]->isNotEmpty())
                                <div class="mt-3 pt-2.5 border-t border-gray-200">
                                    <p class="text-xs font-bold text-gray-600 mb-1.5">Rekomendasi</p>
                                    <div class="mp-field-row">
                                        @foreach ($recommendationsByDemand[$demand->id] as $rec)
                                            <div class="rounded-lg border border-emerald-100 bg-white p-2 text-xs">
                                                <div class="font-bold">{{ $rec['product']->name }}</div>
                                                <div class="text-gray-500">{{ $rec['product']->location }} · Rp {{ number_format($rec['product']->price, 0, ',', '.') }}</div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    @empty
                        <p class="text-xs text-gray-500">Belum ada permintaan.</p>
                    @endforelse
                </div>
            </section>

            <section class="mp-card">
                <h2 class="mp-card__title">Notifikasi Masuk</h2>
                <div class="mp-form">
                    @forelse ($incomingMatches as $match)
                        <div class="mp-item flex flex-wrap items-center justify-between gap-3">
                            <div class="text-xs">
                                <strong class="text-sm">{{ $match->demandRequest->commodity }} · {{ number_format($match->demandRequest->quantity, 0, ',', '.') }} {{ $match->demandRequest->price_unit }}</strong>
                                <p class="text-gray-500">{{ $match->demandRequest->buyer->name }} · {{ $match->demandRequest->location }} · Rp {{ number_format($match->demandRequest->target_price, 0, ',', '.') }}</p>
                                <span class="mp-badge mt-1">{{ $match->matched_criteria_count }}/4 cocok · {{ $match->status }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                @if ($match->status === 'notified')
                                    <form method="POST" action="{{ route('senggol.matches.accept', $match) }}">
                                        @csrf
                                        <button type="submit" class="mp-btn mp-btn--sm">Accept</button>
                                    </form>
                                    <form method="POST" action="{{ route('senggol.matches.ignore', $match) }}">
                                        @csrf
                                        <button type="submit" class="mp-btn mp-btn--ghost mp-btn--sm">Ignore</button>
                                    </form>
                                @elseif (in_array($match->status, ['accepted', 'selected', 'agreed', 'closed'], true))
                                    <a href="{{ route('senggol.matches.show', $match) }}" class="mp-btn mp-btn--sm">Buka Chat</a>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-gray-500">Belum ada notifikasi.</p>
                    @endforelse
                </div>
            </section>

            <section class="mp-card">
                <h2 class="mp-card__title">Permintaan Buyer Terbuka</h2>
                <div class="mp-form">
                    @forelse ($openDemands as $demand)
                        <div class="mp-item flex flex-wrap items-center justify-between gap-3">
                            <div class="text-xs">
                                <strong class="text-sm">{{ $demand->commodity }} ({{ number_format($demand->quantity, 0, ',', '.') }} {{ $demand->price_unit }})</strong>
                                <p class="text-gray-500">{{ $demand->location }} · Rp {{ number_format($demand->target_price, 0, ',', '.') }}/{{ $demand->price_unit }}</p>
                            </div>
                            @if ($demand->matches->isNotEmpty())
                                <a href="{{ route('senggol.matches.show', $demand->matches->first()) }}" class="mp-btn mp-btn--ghost mp-btn--sm">Lihat Deal</a>
                            @else
                                <form method="POST" action="{{ route('senggol.demands.accept', $demand) }}" class="flex items-center gap-2">
                                    @csrf
                                    @if ($myProducts->isNotEmpty())
                                        <select name="product_id" class="mp-input" style="max-width: 150px;">
                                            @foreach ($myProducts as $prod)
                                                <option value="{{ $prod->id }}">{{ $prod->name }}</option>
                                            @endforeach
                                        </select>
                                    @endif
                                    <button type="submit" class="mp-btn mp-btn--sm">Accept</button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <p class="text-xs text-gray-500">Belum ada permintaan terbuka.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
@endsection
