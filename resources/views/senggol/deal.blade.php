@extends('layouts.marketplace')

@section('title', 'Negosiasi Deal')

@section('breadcrumbs')
    <span class="material-symbols-outlined" aria-hidden="true">chevron_right</span>
    <a href="{{ route('senggol.index') }}">SenggolSeller</a>
    <span class="material-symbols-outlined" aria-hidden="true">chevron_right</span>
    <span aria-current="page">{{ $match->demandRequest->commodity }}</span>
@endsection

@section('content')
    @php
        $demand = $match->demandRequest;
        $isSeller = $match->seller_id === $user->id;
    @endphp

    <div class="mp-header">
        <div>
            <h1 class="mp-title">{{ $demand->commodity }}</h1>
            <p class="mp-subtitle">{{ $demand->buyer->name }} ↔ {{ $match->seller->name }} · <span class="mp-badge">{{ $match->status }}</span></p>
        </div>
        @if ($match->order)
            <div class="mp-item">
                <strong class="text-xs">{{ $match->order->order_number }}</strong>
                <div class="text-xs text-primary font-bold">Rp {{ number_format($match->order->total, 0, ',', '.') }}</div>
            </div>
        @endif
    </div>

    <div class="mp-grid-2 is-equal">
        <section class="mp-card">
            <h2 class="mp-card__title">Chat Negosiasi</h2>
            <div class="mp-form mb-4" style="max-height: 360px; overflow-y: auto;">
                @forelse ($match->messages as $msg)
                    <div class="mp-item" style="{{ $msg->sender_id === $user->id ? 'background:#eef6ee;margin-left:1.5rem;' : 'margin-right:1.5rem;' }}">
                        <div class="flex justify-between text-xs mb-1">
                            <strong>{{ $msg->sender->name }}</strong>
                            <span class="text-gray-400">{{ $msg->created_at?->format('H:i') }}</span>
                        </div>
                        <p class="text-xs whitespace-pre-line">{{ $msg->body }}</p>
                        @if ($msg->proposed_unit_price || $msg->proposed_quantity)
                            <div class="text-xs font-semibold text-primary mt-1">
                                @if ($msg->proposed_unit_price) Rp {{ number_format($msg->proposed_unit_price, 0, ',', '.') }} @endif
                                @if ($msg->proposed_quantity) · {{ $msg->proposed_quantity }} {{ $demand->price_unit }} @endif
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="text-xs text-gray-500">Belum ada pesan.</p>
                @endforelse
            </div>

            @if ($match->status !== 'closed')
                <form method="POST" action="{{ route('senggol.matches.messages.store', $match) }}" class="mp-form border-t border-gray-200 pt-3">
                    @csrf
                    <textarea name="body" rows="2" required placeholder="Tulis pesan..." class="mp-input"></textarea>
                    <div class="mp-field-row">
                        <input name="proposed_unit_price" type="number" min="100" placeholder="Usulan harga" class="mp-input">
                        <input name="proposed_quantity" type="number" min="1" placeholder="Usulan qty" class="mp-input">
                    </div>
                    <button type="submit" class="mp-btn">Kirim</button>
                </form>
            @endif
        </section>

        <div class="mp-stack">
            <section class="mp-card">
                <h2 class="mp-card__title">Kesepakatan & Fee</h2>
                <form method="POST" action="{{ route('senggol.matches.agreement', $match) }}" class="mp-form">
                    @csrf
                    <div class="mp-field-row is-3">
                        <div>
                            <label class="mp-label">Harga/Unit</label>
                            <input name="agreed_unit_price" type="number" min="100" value="{{ old('agreed_unit_price', $match->agreed_unit_price ?? $match->effectiveUnitPrice()) }}" @readonly(! $isSeller) class="mp-input">
                        </div>
                        <div>
                            <label class="mp-label">Diskon/Unit</label>
                            <input name="discount_amount" type="number" min="0" value="{{ old('discount_amount', $match->discount_amount) }}" @disabled(! $isSeller) class="mp-input">
                        </div>
                        <div>
                            <label class="mp-label">Qty ({{ $demand->price_unit }})</label>
                            <input name="agreed_quantity" type="number" min="1" required value="{{ old('agreed_quantity', $match->effectiveQuantity()) }}" class="mp-input">
                        </div>
                    </div>

                    <div>
                        <label class="mp-label">Ekspedisi</label>
                        <select name="logistics_partner_id" class="mp-input">
                            @foreach ($logisticsPartners as $partner)
                                <option value="{{ $partner->id }}" @selected($selectedLogistics?->id === $partner->id)>
                                    {{ $partner->name }}
                                    @if ($partner->is_sponsored) (-{{ $partner->fee_discount_percent }}% fee) @endif
                                    · Rp {{ number_format($partner->base_shipping_cost, 0, ',', '.') }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <input name="shipping_notes" type="text" value="{{ old('shipping_notes', $match->shipping_notes) }}" placeholder="Catatan pengiriman" class="mp-input">

                    @if ($match->status !== 'closed')
                        <button type="submit" class="mp-btn">Simpan Kesepakatan</button>
                    @endif
                </form>

                <div class="mp-item mt-4 text-xs mp-form" style="gap: 0.35rem;">
                    <div class="flex justify-between">
                        <span>Subtotal</span>
                        <strong>Rp {{ number_format($pricing['subtotal'], 0, ',', '.') }}</strong>
                    </div>
                    <div class="flex justify-between text-primary">
                        <span>Fee Platform ({{ $pricing['effective_fee_rate'] }}%)</span>
                        <strong>Rp {{ number_format($pricing['platform_fee'], 0, ',', '.') }}</strong>
                    </div>
                    <div class="flex justify-between">
                        <span>Ongkir</span>
                        <strong>Rp {{ number_format($pricing['shipping_cost'], 0, ',', '.') }}</strong>
                    </div>
                    <div class="flex justify-between border-t border-gray-200 pt-2 text-sm">
                        <strong>Total</strong>
                        <strong class="text-primary">Rp {{ number_format($pricing['total'], 0, ',', '.') }}</strong>
                    </div>
                </div>
            </section>

            @if ($match->status !== 'closed')
                <section class="mp-card">
                    <h2 class="mp-card__title">Buat Order</h2>
                    <form method="POST" action="{{ route('senggol.matches.close', $match) }}" class="mp-form">
                        @csrf
                        <input type="hidden" name="logistics_partner_id" value="{{ $selectedLogistics?->id }}">
                        <div class="mp-field-row">
                            <input name="recipient_name" type="text" required value="{{ old('recipient_name', $demand->buyer->name) }}" placeholder="Nama Penerima" class="mp-input">
                            <input name="recipient_phone" type="text" required value="{{ old('recipient_phone', '081234567890') }}" placeholder="Telepon" class="mp-input">
                        </div>
                        <input name="shipping_street" type="text" required value="{{ old('shipping_street') }}" placeholder="Alamat lengkap" class="mp-input">
                        <div class="mp-field-row">
                            <input name="shipping_city" type="text" required value="{{ old('shipping_city', $demand->location) }}" placeholder="Kota" class="mp-input">
                            <input name="shipping_province" type="text" required value="{{ old('shipping_province', $demand->province ?? 'Jawa Timur') }}" placeholder="Provinsi" class="mp-input">
                        </div>
                        <select name="payment_method" required class="mp-input">
                            @if ($demand->buyer->instant_pay_enabled)
                                <option value="instant_pay" selected>
                                    InstantPay Escrow ({{ strtoupper($demand->buyer->instant_pay_frequency) }} {{ $demand->buyer->instant_pay_time }} · {{ $paymentMethods[$demand->buyer->instant_pay_method] ?? $demand->buyer->instant_pay_method }})
                                </option>
                            @endif
                            @foreach ($paymentMethods as $code => $label)
                                <option value="{{ $code }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="mp-btn mp-btn--full">Konfirmasi & Buat Order</button>
                    </form>
                </section>
            @endif
        </div>
    </div>
@endsection
