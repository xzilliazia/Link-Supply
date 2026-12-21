@extends('layouts.marketplace')

@section('title', 'Status Pesanan '.$order->order_number)

@section('breadcrumbs')
    <span class="mx-2 text-gray-400">/</span>
    <span>Status Pesanan</span>
@endsection

@section('content')
    @php
        $paid = $order->payment_method === 'instant_pay'
            ? $order->instantPayTransactions->isNotEmpty()
                && $order->instantPayTransactions->every(fn ($transaction) => $transaction->paid_at !== null)
            : in_array($order->status, ['paid', 'processing', 'shipped', 'delivered', 'completed'], true);
        $shippingLabels = [
            'processing' => 'Pesanan sedang diproses',
            'packed' => 'Barang sudah dikemas',
            'shipped' => 'Barang sedang dikirim',
            'delivered' => 'Barang sudah sampai',
            'cancelled' => 'Pesanan dibatalkan',
        ];
        $shippingStatus = $shippingLabels[$order->shipping_status] ?? 'Status pengiriman: '.$order->shipping_status;
    @endphp

    <section class="mx-auto max-w-4xl rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-8">
        <div class="flex flex-col gap-4 border-b border-gray-100 pb-6 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-emerald-700">Status pesanan</p>
                <h1 class="mt-1 text-2xl font-extrabold text-gray-900">{{ $order->order_number }}</h1>
                <p class="mt-2 text-sm text-gray-500">Dibuat {{ $order->created_at->format('d M Y, H:i') }}</p>
            </div>
            <a href="{{ route('catalog.index') }}" class="inline-flex w-fit items-center rounded-lg border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">Kembali belanja</a>
        </div>

        @if ($order->status === 'pending' && ! $order->instantPayTransactions->contains(fn ($transaction) => $transaction->paid_at !== null))
            <form action="{{ route('orders.cancel', $order->order_number) }}" method="POST" class="mt-5" onsubmit="return confirm('Batalkan pesanan ini? Stok akan dikembalikan.')">
                @csrf
                <button type="submit" class="inline-flex items-center gap-2 rounded-lg border border-red-200 px-4 py-2 text-sm font-bold text-red-700 hover:bg-red-50">
                    <span class="material-symbols-outlined text-lg">cancel</span>
                    Batalkan pesanan
                </button>
            </form>
        @endif

        <div class="mt-6 grid gap-4 sm:grid-cols-2">
            <article class="rounded-xl border border-gray-200 bg-gray-50 p-5">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-2xl {{ $paid ? 'text-emerald-600' : 'text-amber-600' }}">{{ $paid ? 'check_circle' : 'pending' }}</span>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Pembayaran</p>
                        <p class="mt-1 font-bold text-gray-900">{{ $paid ? 'Sudah dibayar' : 'Menunggu pembayaran' }}</p>
                    </div>
                </div>
                <p class="mt-3 text-sm text-gray-600">{{ config('supplylink.payment_methods.'.$order->payment_method, str($order->payment_method)->replace('_', ' ')->title()) }}</p>
                @if ($order->payment_method === 'instant_pay' && $order->instantPayTransactions->isNotEmpty())
                    <p class="mt-2 text-xs text-gray-500">{{ $order->instantPayTransactions->count() }} transaksi tercatat di escrow database.</p>
                @endif
            </article>

            <article class="rounded-xl border border-gray-200 bg-gray-50 p-5">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-2xl text-emerald-700">local_shipping</span>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Status barang</p>
                        <p class="mt-1 font-bold text-gray-900">{{ $shippingStatus }}</p>
                    </div>
                </div>
                <p class="mt-3 text-sm text-gray-600">Posisi: {{ $order->shipping_position ?: 'Menunggu pembaruan dari penjual atau mitra logistik.' }}</p>
                @if ($order->logisticsPartner)
                    <p class="mt-2 text-xs text-gray-500">Mitra logistik: {{ $order->logisticsPartner->name }} · Estimasi {{ $order->logisticsPartner->estimated_days }}</p>
                @endif
            </article>
        </div>

        <div class="mt-7">
            <h2 class="text-lg font-bold text-gray-900">Barang yang dipesan</h2>
            <div class="mt-3 divide-y divide-gray-100 rounded-xl border border-gray-200">
                @foreach ($order->items as $item)
                    <div class="flex items-center justify-between gap-4 p-4">
                        <div>
                            <p class="font-semibold text-gray-900">{{ $item->product_name }}</p>
                            <p class="mt-1 text-xs text-gray-500">{{ number_format($item->quantity, 0, ',', '.') }} {{ $item->price_unit }} × Rp {{ number_format($item->unit_price, 0, ',', '.') }}</p>
                        </div>
                        <p class="shrink-0 font-bold text-gray-900">Rp {{ number_format($item->line_total, 0, ',', '.') }}</p>
                    </div>
                @endforeach
                <div class="flex justify-between gap-4 bg-gray-50 p-4 font-extrabold text-gray-900">
                    <span>Total pesanan</span>
                    <span>Rp {{ number_format($order->total, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>

        <div class="mt-6 rounded-xl border border-gray-200 p-4">
            <h2 class="font-bold text-gray-900">Alamat tujuan</h2>
            <p class="mt-2 text-sm font-semibold text-gray-800">{{ $order->recipient_name }} · {{ $order->recipient_phone }}</p>
            <p class="mt-1 text-sm text-gray-600">{{ $order->shipping_street }}, {{ $order->shipping_city }}, {{ $order->shipping_province }} {{ $order->shipping_postal_code }}</p>
        </div>
    </section>
@endsection
