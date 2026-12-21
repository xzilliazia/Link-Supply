@extends('layouts.marketplace')

@section('title', 'Konfigurasi InstantPay')

@section('breadcrumbs')
    <span class="material-symbols-outlined" aria-hidden="true">chevron_right</span>
    <span aria-current="page">InstantPay</span>
@endsection

@section('content')
    <div class="mp-header">
        <div>
            <h1 class="mp-title">InstantPay</h1>
            <p class="mp-subtitle">Atur konfigurasi awal sekali, lalu pilih InstantPay di menu Pembayaran — supplier akan terpilih otomatis dari pesanan Anda.</p>
        </div>
        @if ($user->isSeller())
            <div class="mp-item">
                <div class="text-[11px] font-bold uppercase text-gray-500">Saldo Escrow</div>
                <div class="text-lg font-extrabold text-primary">Rp {{ number_format($user->escrow_balance, 0, ',', '.') }}</div>
            </div>
        @endif
    </div>

    <div class="mp-grid-2">
        <section class="mp-card">
            <div class="flex items-center justify-between gap-2 mb-3">
                <h2 class="mp-card__title mb-0">Konfigurasi Awal InstantPay</h2>
                @if ($user->instant_pay_enabled)
                    <span class="mp-badge">Aktif di Pembayaran</span>
                @else
                    <span class="mp-badge mp-badge--amber">Nonaktif</span>
                @endif
            </div>

            <form method="POST" action="{{ route('instant-pay.settings.update') }}" class="mp-form">
                @csrf
                <label class="mp-item flex items-center justify-between gap-3 cursor-pointer">
                    <div>
                        <strong class="text-xs sm:text-sm block">Aktifkan InstantPay</strong>
                        <span class="text-xs text-gray-500">Tampilkan opsi InstantPay Escrow saat Checkout &amp; Closing Deal</span>
                    </div>
                    <input type="checkbox" name="instant_pay_enabled" value="1" @checked(old('instant_pay_enabled', $user->instant_pay_enabled)) class="h-4 w-4">
                </label>

                <div>
                    <label for="instant_pay_method" class="mp-label">Sumber Pembayaran Default</label>
                    <select id="instant_pay_method" name="instant_pay_method" required class="mp-input">
                        @foreach ($paymentMethods as $code => $label)
                            @if ($code !== 'cod')
                                <option value="{{ $code }}" @selected(old('instant_pay_method', $user->instant_pay_method) === $code)>{{ $label }}</option>
                            @endif
                        @endforeach
                    </select>
                </div>

                <div class="mp-field-row">
                    <div>
                        <label for="instant_pay_frequency" class="mp-label">Frekuensi Rutin</label>
                        <select id="instant_pay_frequency" name="instant_pay_frequency" required class="mp-input">
                            <option value="daily" @selected(old('instant_pay_frequency', $user->instant_pay_frequency) === 'daily')>Harian</option>
                            <option value="weekly" @selected(old('instant_pay_frequency', $user->instant_pay_frequency) === 'weekly')>Mingguan</option>
                            <option value="custom" @selected(old('instant_pay_frequency', $user->instant_pay_frequency) === 'custom')>Tanggal Khusus</option>
                        </select>
                    </div>
                    <div>
                        <label for="instant_pay_time" class="mp-label">Jam Pembayaran</label>
                        <input id="instant_pay_time" name="instant_pay_time" type="time" required value="{{ old('instant_pay_time', $user->instant_pay_time ?? '05:00') }}" class="mp-input">
                    </div>
                </div>

                <div class="mp-field-row">
                    <div>
                        <label for="instant_pay_date" class="mp-label">Tanggal (jika Custom)</label>
                        <input id="instant_pay_date" name="instant_pay_date" type="date" value="{{ old('instant_pay_date', $user->instant_pay_date?->toDateString()) }}" class="mp-input">
                    </div>
                    <div>
                        <label for="instant_pay_day_of_week" class="mp-label">Hari (0-6 Mingguan)</label>
                        <input id="instant_pay_day_of_week" name="instant_pay_day_of_week" type="number" min="0" max="6" value="{{ old('instant_pay_day_of_week', $user->instant_pay_day_of_week) }}" placeholder="1 = Senin" class="mp-input">
                    </div>
                </div>

                <button type="submit" class="mp-btn mp-btn--full">Simpan Konfigurasi</button>
            </form>
        </section>

        <div class="mp-stack">
            <section class="mp-card">
                <h2 class="mp-card__title">Jadwal Aktif (Otomatis per Seller)</h2>
                <div class="mp-form">
                    @forelse ($schedules as $schedule)
                        <div class="mp-item flex flex-wrap items-center justify-between gap-3 text-xs">
                            <div>
                                <strong class="text-sm">{{ $schedule->item_name }}</strong>
                                <p class="text-gray-500">{{ $schedule->buyer->name }} → {{ $schedule->seller->name }}</p>
                                <p class="text-primary font-semibold mt-0.5">
                                    Rp {{ number_format($schedule->total_amount, 0, ',', '.') }} · {{ strtoupper($schedule->frequency) }} {{ $schedule->schedule_time }}
                                </p>
                            </div>
                            @if ($schedule->buyer_id === $user->id)
                                <form method="POST" action="{{ route('instant-pay.schedules.pay', $schedule) }}">
                                    @csrf
                                    <button type="submit" class="mp-btn mp-btn--sm">Bayar Siklus Berikutnya</button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <p class="text-xs text-gray-500">Belum ada jadwal. Checkout pesanan dengan metode InstantPay untuk membuat jadwal otomatis per seller.</p>
                    @endforelse
                </div>
            </section>

            <section class="mp-card">
                <h2 class="mp-card__title">Transaksi Escrow Rekening SupplyLink</h2>
                <div class="mp-form">
                    @forelse ($transactions as $tx)
                        <div class="mp-item flex flex-wrap items-center justify-between gap-3 text-xs">
                            <div>
                                <strong class="text-sm">{{ $tx->reference_code }} · {{ $tx->seller->name }}</strong>
                                <p class="text-gray-600">{{ $tx->schedule?->item_name }}</p>
                                <p class="text-gray-500">
                                    Total Rp {{ number_format($tx->amount, 0, ',', '.') }} · Untuk Supplier Rp {{ number_format($tx->seller_payout, 0, ',', '.') }}
                                </p>
                                <div class="mt-1">
                                    @if ($tx->escrow_status === 'held_in_supplylink')
                                        <span class="mp-badge mp-badge--amber">Ditahan SupplyLink</span>
                                    @elseif ($tx->escrow_status === 'delivered_released')
                                        <span class="mp-badge">Cair ke Supplier</span>
                                    @else
                                        <span class="mp-badge">{{ $tx->escrow_status }}</span>
                                    @endif
                                </div>
                            </div>
                            @if ($tx->buyer_id === $user->id && $tx->escrow_status === 'held_in_supplylink')
                                <form method="POST" action="{{ route('instant-pay.transactions.confirm-delivery', $tx) }}">
                                    @csrf
                                    <button type="submit" class="mp-btn mp-btn--sm">Barang Sudah Sampai</button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <p class="text-xs text-gray-500">Belum ada transaksi escrow.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
@endsection
