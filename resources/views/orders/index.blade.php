@extends('layouts.marketplace')

@section('title', 'Pesanan Saya')

@section('breadcrumbs')
    <span class="mx-2 text-gray-400">/</span>
    <span>Pesanan Saya</span>
@endsection

@section('content')
    <section class="mx-auto max-w-4xl rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-8">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-emerald-700">Akun pembeli</p>
                <h1 class="mt-1 text-2xl font-extrabold text-gray-900">Pesanan Saya</h1>
                <p class="mt-2 text-sm text-gray-500">Status pembayaran dan pengiriman pesanan Anda.</p>
            </div>
            <a href="{{ route('catalog.index') }}" class="rounded-lg bg-primary px-4 py-2 text-sm font-bold text-white hover:bg-primary-dark">Mulai belanja</a>
        </div>

        @if ($orders->isEmpty())
            <div class="mt-6 rounded-xl border border-dashed border-gray-300 bg-gray-50 p-8 text-center">
                <span class="material-symbols-outlined text-4xl text-gray-400">receipt_long</span>
                <p class="mt-2 font-semibold text-gray-700">Belum ada pesanan.</p>
                <p class="mt-1 text-sm text-gray-500">Pesanan yang dibuat setelah masuk akun akan tampil di sini.</p>
            </div>
        @else
            <div class="mt-6 space-y-3">
                @foreach ($orders as $order)
                    <a href="{{ route('orders.show', $order->order_number) }}" class="block rounded-xl border border-gray-200 p-4 transition hover:border-emerald-300 hover:bg-emerald-50/30">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="font-extrabold text-gray-900">{{ $order->order_number }}</p>
                                <p class="mt-1 text-xs text-gray-500">{{ $order->created_at->format('d M Y, H:i') }}</p>
                            </div>
                            <span class="rounded-full px-3 py-1 text-xs font-bold {{ $order->payment_method === 'instant_pay' && $order->escrow_status ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                {{ $order->payment_method === 'instant_pay' && $order->escrow_status ? 'Pembayaran tercatat' : 'Menunggu pembayaran' }}
                            </span>
                        </div>
                        <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-sm">
                            <span class="text-gray-600">Status barang: {{ str($order->shipping_status)->replace('_', ' ')->title() }}</span>
                            <span class="font-bold text-gray-900">Rp {{ number_format($order->total, 0, ',', '.') }}</span>
                        </div>
                    </a>
                @endforeach
            </div>

            <div class="mt-5">{{ $orders->links() }}</div>
        @endif
    </section>
@endsection
