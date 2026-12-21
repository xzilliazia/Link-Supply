@extends('layouts.marketplace')

@section('title', 'Statistik & Langganan')

@section('breadcrumbs')
    <span class="material-symbols-outlined" aria-hidden="true">chevron_right</span>
    <span aria-current="page">Statistik</span>
@endsection

@section('content')
    <div class="mp-header">
        <div>
            <h1 class="mp-title">Statistik & Langganan</h1>
            <p class="mp-subtitle">Supplier premium dan analytics harga pasar khusus Buyer.</p>
        </div>
        @if ($isSubscribed && $activeSubscription)
            <span class="mp-badge">Aktif s/d {{ $activeSubscription->expires_at->format('d M Y') }}</span>
        @endif
    </div>

    @if (! $user->isBuyer())
        <div class="mp-card text-sm">
            Fitur ini khusus akun <strong>Buyer</strong>.
        </div>
    @else
        <div class="mp-grid-3 mb-6">
            @foreach ($plans as $planKey => $plan)
                <div class="mp-card flex flex-col justify-between gap-4">
                    <div>
                        <h2 class="mp-card__title mb-1">{{ $plan['name'] }}</h2>
                        <div class="text-xl font-extrabold text-primary">
                            Rp {{ number_format($plan['monthly_price'], 0, ',', '.') }}<span class="text-xs font-normal text-gray-500">/bln</span>
                        </div>
                        <ul class="mt-3 space-y-1 text-xs text-gray-600">
                            <li>✓ Supplier Premium</li>
                            <li>✓ Analytics Harga Pasar</li>
                        </ul>
                    </div>
                    <form method="POST" action="{{ route('subscription.store') }}">
                        @csrf
                        <input type="hidden" name="plan" value="{{ $planKey }}">
                        <button type="submit" class="mp-btn mp-btn--full">
                            {{ $activeSubscription?->plan === $planKey ? 'Perpanjang' : 'Aktifkan' }}
                        </button>
                    </form>
                </div>
            @endforeach
        </div>

        @if ($isSubscribed && $marketAnalytics)
            <div class="mp-grid-2 is-equal">
                <section class="mp-card">
                    <h2 class="mp-card__title">Analytics Harga Pasar</h2>
                    <div class="overflow-x-auto">
                        <table class="mp-table">
                            <thead>
                                <tr>
                                    <th>Kategori</th>
                                    <th>Min</th>
                                    <th>Rata-rata</th>
                                    <th>Max</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($marketAnalytics['by_category'] as $row)
                                    <tr>
                                        <td><strong>{{ $row['category'] }}</strong></td>
                                        <td>Rp {{ number_format($row['min_price'], 0, ',', '.') }}</td>
                                        <td class="text-primary font-bold">Rp {{ number_format($row['avg_price'], 0, ',', '.') }}</td>
                                        <td>Rp {{ number_format($row['max_price'], 0, ',', '.') }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-gray-500">Belum ada data.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($marketAnalytics['recent_deals_avg_price'])
                        <p class="mt-3 text-xs font-semibold text-primary">
                            Rata-rata deal ({{ $marketAnalytics['closed_deals_count'] }}): Rp {{ number_format($marketAnalytics['recent_deals_avg_price'], 0, ',', '.') }}
                        </p>
                    @endif
                </section>

                <section class="mp-card">
                    <h2 class="mp-card__title">Supplier Premium</h2>
                    <div class="mp-form">
                        @forelse ($premiumSuppliers as $supplier)
                            <div class="mp-item text-xs">
                                <div class="flex justify-between items-center">
                                    <strong class="text-sm">{{ $supplier->name }}</strong>
                                    <span class="mp-badge mp-badge--amber">Premium</span>
                                </div>
                                <p class="text-gray-500">{{ $supplier->location ?? '-' }}, {{ $supplier->province ?? '-' }}</p>
                                @if ($supplier->products->isNotEmpty())
                                    <div class="mt-2 flex flex-wrap gap-1.5">
                                        @foreach ($supplier->products->take(4) as $prod)
                                            <span class="rounded border border-gray-200 bg-white px-2 py-0.5">{{ $prod->name }} · Rp {{ number_format($prod->price, 0, ',', '.') }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @empty
                            <p class="text-xs text-gray-500">Belum ada supplier premium.</p>
                        @endforelse
                    </div>
                </section>
            </div>
        @endif
    @endif
@endsection
