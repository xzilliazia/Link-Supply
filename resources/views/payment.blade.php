<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="api-base-url" content="{{ rtrim(config('app.url'), '/') }}/api">
    <title>Pembayaran & Checkout - Link Supply</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    
    <link rel="stylesheet" href="{{ asset('css/tailwind.css') }}">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body class="checkout-page font-sans text-text-main text-sm antialiased bg-gray-50/80 min-h-screen flex flex-col">

    <header class="sticky top-0 z-40 w-full bg-white border-b border-gray-200 px-4 sm:px-8 py-3.5 shadow-2xs">
        <div class="max-w-6xl mx-auto flex items-center justify-between gap-4">
            <div class="flex items-center gap-6">
                <a href="/" class="flex items-center gap-1.5 group">
                    <span class="material-symbols-outlined text-primary text-3xl">eco</span>
                    <div class="text-xl sm:text-2xl font-extrabold flex items-center tracking-tight">
                        <span class="text-primary">Link</span><span class="text-[#1c1c1c]">Supply.</span>
                    </div>
                </a>
                <div class="hidden md:flex items-center text-xs text-gray-400 gap-2 border-l border-gray-200 pl-6">
                    <span class="text-gray-500 font-medium">1. Keranjang</span>
                    <span class="material-symbols-outlined text-sm">chevron_right</span>
                    <span class="text-primary font-bold">2. Pembayaran</span>
                    <span class="material-symbols-outlined text-sm">chevron_right</span>
                    <span class="text-gray-400">3. Selesai</span>
                </div>
            </div>

            <a href="/" class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-semibold text-gray-600 hover:text-primary transition-colors bg-gray-100 hover:bg-emerald-50 px-3 py-1.5 rounded-lg border border-gray-200 hover:border-border-custom">
                <span class="material-symbols-outlined text-base">arrow_back</span>
                <span>Kembali Belanja</span>
            </a>
        </div>
    </header>

    <main class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-8 py-6 sm:py-8">
        <div class="mb-6">
            <h1 class="text-xl sm:text-2xl font-extrabold text-gray-900">Konfirmasi & Pembayaran</h1>
            <p class="text-xs sm:text-sm text-gray-500 mt-1">Pilih alamat tujuan pengiriman dan metode pembayaran yang Anda inginkan.</p>
        </div>

        <div id="checkoutFeedback" class="hidden text-sm rounded-lg p-3 mb-5" role="status" aria-live="polite"></div>

        <div id="emptyCartView" class="hidden py-16 text-center bg-white border border-dashed border-gray-300 rounded-2xl p-8 shadow-xs">
            <span class="material-symbols-outlined text-6xl text-gray-300 mb-3 block">remove_shopping_cart</span>
            <h2 class="text-lg font-bold text-gray-800 mb-1">Keranjang Belanja Masih Kosong</h2>
            <p class="text-xs sm:text-sm text-gray-500 max-w-md mx-auto mb-6">Silakan pilih komoditas atau produk pasokan terlebih dahulu sebelum melanjutkan proses pembayaran.</p>
            <a href="/" class="inline-flex items-center gap-2 bg-primary hover:bg-primary-dark text-white text-xs sm:text-sm font-bold py-2.5 px-6 rounded-lg shadow-sm transition-colors">
                <span class="material-symbols-outlined text-lg">storefront</span>
                <span>Eksplor Produk Sekarang</span>
            </a>
        </div>

        <div id="checkoutGrid" class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            
            <div class="lg:col-span-2 space-y-6">
                
                <section class="bg-white border border-gray-200 rounded-2xl p-4 sm:p-6 shadow-xs">
                    <div class="flex items-center justify-between pb-4 border-b border-gray-100 mb-4">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-primary text-2xl">location_on</span>
                            <h2 class="text-base font-bold text-gray-900">Alamat Pengiriman</h2>
                        </div>
                        @auth
                            <button id="btnToggleNewAddress" class="inline-flex items-center gap-1 text-xs font-bold text-primary hover:text-primary-dark cursor-pointer bg-emerald-50 hover:bg-emerald-100 px-3 py-1.5 rounded-lg border border-border-custom transition-colors">
                                <span class="material-symbols-outlined text-base">add</span>
                                <span>Tambah Alamat</span>
                            </button>
                        @endauth
                    </div>

                    @auth
                        <form id="newAddressForm" class="hidden mb-5 p-4 bg-emerald-50/50 border border-border-custom rounded-xl space-y-3">
                        <div class="flex items-center justify-between border-b border-border-custom/40 pb-2">
                            <h3 class="text-xs font-bold text-primary-dark">Tambah Alamat Baru</h3>
                            <button type="button" id="btnCancelNewAddress" class="text-gray-400 hover:text-gray-600 text-xs cursor-pointer">
                                <span class="material-symbols-outlined text-base">close</span>
                            </button>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-gray-700 mb-1">Label Alamat</label>
                            <input type="text" id="inputLabel" required placeholder="Contoh: Gudang Utama, Kantor, Toko" class="w-full text-xs px-3 py-2 border border-gray-300 rounded-lg outline-none bg-white focus:border-primary">
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <div>
                                <label class="block text-[11px] font-semibold text-gray-700 mb-1">Nama Penerima</label>
                                <input type="text" id="inputRecipient" required placeholder="Nama kontak / penanggung jawab" class="w-full text-xs px-3 py-2 border border-gray-300 rounded-lg outline-none bg-white focus:border-primary">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-gray-700 mb-1">Nomor Telepon</label>
                                <input type="tel" id="inputPhone" required placeholder="081234567890" class="w-full text-xs px-3 py-2 border border-gray-300 rounded-lg outline-none bg-white focus:border-primary">
                            </div>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-gray-700 mb-1">Alamat Lengkap</label>
                            <textarea id="inputStreet" required rows="2" placeholder="Nama jalan, nomor gedung/gudang, RT/RW" class="w-full text-xs px-3 py-2 border border-gray-300 rounded-lg outline-none bg-white focus:border-primary"></textarea>
                        </div>
                        <div class="grid grid-cols-3 gap-2">
                            <div>
                                <label class="block text-[11px] font-semibold text-gray-700 mb-1">Kota / Kab</label>
                                <input type="text" id="inputCity" required placeholder="Surabaya" class="w-full text-xs px-3 py-2 border border-gray-300 rounded-lg outline-none bg-white focus:border-primary">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-gray-700 mb-1">Provinsi</label>
                                <input type="text" id="inputProvince" required placeholder="Jawa Timur" class="w-full text-xs px-3 py-2 border border-gray-300 rounded-lg outline-none bg-white focus:border-primary">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-gray-700 mb-1">Kode Pos</label>
                                <input type="text" id="inputPostalCode" placeholder="60111" class="w-full text-xs px-3 py-2 border border-gray-300 rounded-lg outline-none bg-white focus:border-primary">
                            </div>
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" id="btnCancelNewAddress2" class="px-3 py-1.5 bg-white border border-gray-300 text-gray-700 text-xs font-semibold rounded-lg hover:bg-gray-50 cursor-pointer">
                                Batal
                            </button>
                            <button type="submit" class="px-4 py-1.5 bg-primary hover:bg-primary-dark text-white text-xs font-bold rounded-lg shadow-xs cursor-pointer transition-colors">
                                Simpan Alamat
                            </button>
                        </div>
                        </form>
                    @endauth

                    <div id="paymentAddressList" class="space-y-3"></div>
                </section>

                <section class="bg-white border border-gray-200 rounded-2xl p-4 sm:p-6 shadow-xs">
                    <div class="flex items-center gap-2 pb-4 border-b border-gray-100 mb-4">
                        <span class="material-symbols-outlined text-primary text-2xl">payments</span>
                        <h2 class="text-base font-bold text-gray-900">Metode Pembayaran</h2>
                    </div>

                    <div class="space-y-3" id="paymentMethodsList">
                        @php
                            $instantPayActive = auth()->check() && auth()->user()->instant_pay_enabled;
                        @endphp

                        @auth
                            @if ($instantPayActive)
                                <label class="payment-option flex items-center justify-between p-4 border-2 border-primary bg-emerald-50/30 rounded-xl cursor-pointer transition-all shadow-2xs" data-method="instant_pay">
                                    <div class="flex items-center gap-3.5">
                                        <input type="radio" name="paymentMethod" value="instant_pay" checked class="text-primary focus:ring-primary h-4.5 w-4.5 cursor-pointer">
                                        <div class="w-12 h-10 bg-white border border-emerald-200 rounded-lg flex items-center justify-center p-1.5 shrink-0 shadow-2xs">
                                            <span class="material-symbols-outlined text-primary text-2xl">shield</span>
                                        </div>
                                        <div>
                                            <div class="font-bold text-gray-900 text-xs sm:text-sm">InstantPay Escrow</div>
                                            <div class="text-[11px] text-gray-600">
                                                {{ strtoupper(auth()->user()->instant_pay_frequency) }} pukul {{ auth()->user()->instant_pay_time }}
                                                via {{ config('supplylink.payment_methods.'.auth()->user()->instant_pay_method, auth()->user()->instant_pay_method) }}
                                                · Seller terpilih otomatis per produk
                                            </div>
                                        </div>
                                    </div>
                                    <span class="text-[10px] font-bold text-emerald-800 bg-emerald-100 border border-emerald-300 px-2 py-0.5 rounded-full">Escrow Otomatis</span>
                                </label>
                            @else
                                <div class="p-3.5 rounded-xl border border-dashed border-emerald-300 bg-emerald-50/40 flex items-center justify-between gap-3 text-xs">
                                    <div class="flex items-center gap-2 text-gray-700">
                                        <span class="material-symbols-outlined text-primary text-xl">shield</span>
                                        <span>Ingin bayar terjadwal &amp; dana aman di Escrow per Seller?</span>
                                    </div>
                                    <a href="{{ route('instant-pay.index') }}" class="font-bold text-primary hover:underline shrink-0">Konfigurasi InstantPay &rarr;</a>
                                </div>
                            @endif
                        @endauth

                        <label class="payment-option flex items-center justify-between p-4 {{ $instantPayActive ? 'border border-gray-200 hover:border-border-custom bg-white' : 'border-2 border-primary bg-emerald-50/30' }} rounded-xl cursor-pointer transition-all shadow-2xs" data-method="gopay">
                            <div class="flex items-center gap-3.5">
                                <input type="radio" name="paymentMethod" value="gopay" @checked(! $instantPayActive) class="text-primary focus:ring-primary h-4.5 w-4.5 cursor-pointer">
                                <div class="w-12 h-10 bg-white border border-gray-200 rounded-lg flex items-center justify-center p-1.5 shrink-0 shadow-2xs">
                                    <img src="{{ asset('assets/images/gopay-seeklogo.png') }}" alt="GoPay" class="h-6 w-auto object-contain">
                                </div>
                                <div>
                                    <div class="font-bold text-gray-900 text-xs sm:text-sm">GoPay</div>
                                    <div class="text-[11px] text-gray-500">Bayar instan via aplikasi GoPay atau QRIS</div>
                                </div>
                            </div>
                            <span class="text-[10px] font-bold text-emerald-800 bg-emerald-100 border border-emerald-300 px-2 py-0.5 rounded-full">Otomatis</span>
                        </label>

                        <label class="payment-option flex items-center justify-between p-4 border border-gray-200 hover:border-border-custom bg-white rounded-xl cursor-pointer transition-all shadow-2xs" data-method="shopeepay">
                            <div class="flex items-center gap-3.5">
                                <input type="radio" name="paymentMethod" value="shopeepay" class="text-primary focus:ring-primary h-4.5 w-4.5 cursor-pointer">
                                <div class="w-12 h-10 bg-white border border-gray-200 rounded-lg flex items-center justify-center p-1.5 shrink-0 shadow-2xs">
                                    <img src="{{ asset('assets/images/shopeepay.png') }}" alt="ShopeePay" class="h-6 w-auto object-contain">
                                </div>
                                <div>
                                    <div class="font-bold text-gray-900 text-xs sm:text-sm">ShopeePay</div>
                                    <div class="text-[11px] text-gray-500">Bayar via saldo ShopeePay atau scan barcode</div>
                                </div>
                            </div>
                            <span class="text-[10px] font-bold text-emerald-800 bg-emerald-100 border border-emerald-300 px-2 py-0.5 rounded-full">Otomatis</span>
                        </label>

                        <label class="payment-option flex items-center justify-between p-4 border border-gray-200 hover:border-border-custom bg-white rounded-xl cursor-pointer transition-all shadow-2xs" data-method="indomaret">
                            <div class="flex items-center gap-3.5">
                                <input type="radio" name="paymentMethod" value="indomaret" class="text-primary focus:ring-primary h-4.5 w-4.5 cursor-pointer">
                                <div class="w-12 h-10 bg-white border border-gray-200 rounded-lg flex items-center justify-center p-1.5 shrink-0 shadow-2xs">
                                    <span class="material-symbols-outlined text-primary text-2xl">store</span>
                                </div>
                                <div>
                                    <div class="font-bold text-gray-900 text-xs sm:text-sm">Indomaret / Gerai Retail</div>
                                    <div class="text-[11px] text-gray-500">Bayar di gerai Indomaret terdekat dengan kode bayar</div>
                                </div>
                            </div>
                            <span class="text-[10px] font-medium text-gray-600 bg-gray-100 border border-gray-200 px-2 py-0.5 rounded-full">Gerai Retail</span>
                        </label>

                    </div>
                </section>

                <section class="bg-white border border-gray-200 rounded-2xl p-4 sm:p-6 shadow-xs">
                    <div class="flex items-center justify-between pb-4 border-b border-gray-100 mb-4">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-primary text-2xl">inventory_2</span>
                            <h2 class="text-base font-bold text-gray-900">Rincian Komoditas Dipesan</h2>
                        </div>
                        <span id="orderItemCount" class="text-xs font-semibold text-gray-500">0 Item</span>
                    </div>

                    <div id="paymentCartItems" class="divide-y divide-gray-100"></div>
                </section>

            </div>

            <div class="lg:col-span-1 sticky top-20">
                <div class="bg-white border border-gray-200 rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
                    <h2 class="text-base font-bold text-gray-900 pb-3 border-b border-gray-100">Ringkasan Pembayaran</h2>

                    <div class="space-y-2.5 text-xs">
                        <div class="flex justify-between text-gray-600">
                            <span>Subtotal Komoditas</span>
                            <span id="summarySubtotal" class="font-bold text-gray-900">Rp 0</span>
                        </div>
                        <div class="flex justify-between text-gray-600">
                            <span>Biaya Logistik</span>
                            <span class="font-medium text-gray-500">Dihitung setelah konfirmasi</span>
                        </div>
                    </div>

                    @if (isset($logisticsPartners) && $logisticsPartners->isNotEmpty())
                        <div class="pt-3 border-t border-gray-100 space-y-1.5">
                            <label for="logisticsPartnerSelect" class="block text-xs font-bold text-gray-700">Ekspedisi (Sponsor = Diskon Fee Platform)</label>
                            <select id="logisticsPartnerSelect" class="w-full text-xs px-2.5 py-2 border border-gray-300 rounded-lg bg-white">
                                @foreach ($logisticsPartners as $partner)
                                    <option value="{{ $partner->id }}" @selected($partner->is_default)>
                                        {{ $partner->name }}
                                        @if ($partner->is_sponsored) (-{{ $partner->fee_discount_percent }}% fee) @endif
                                        · Ongkir Rp {{ number_format($partner->base_shipping_cost, 0, ',', '.') }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="pt-3 border-t border-gray-100 flex justify-between items-baseline">
                        <div>
                            <div class="text-xs text-gray-500 font-medium">Subtotal Produk</div>
                            <div class="text-[11px] text-gray-400">Biaya logistik belum termasuk</div>
                        </div>
                        <div id="summaryTotal" class="text-lg sm:text-xl font-extrabold text-primary-dark">
                            Rp 0
                        </div>
                    </div>

                    <button id="btnBayarSekarang" type="button" class="w-full bg-primary hover:bg-primary-dark active:scale-[0.99] text-white font-bold py-3.5 px-4 rounded-xl shadow-md transition-all flex items-center justify-center gap-2 cursor-pointer mt-4">
                        <span class="material-symbols-outlined text-xl">lock</span>
                        <span>Buat Pesanan</span>
                    </button>

                    <div class="flex items-center justify-center gap-2 text-[11px] text-gray-400 pt-1">
                        <span class="material-symbols-outlined text-sm text-emerald-600">verified_user</span>
                        <span>Transaksi Aman & Terenkripsi LinkSupply</span>
                    </div>
                </div>
            </div>

        </div>
    </main>

    <footer class="bg-white border-t border-gray-200 py-6 mt-12">
        <div class="max-w-6xl mx-auto px-4 sm:px-8 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-gray-500">
            <p>&copy; 2026 LinkSupply. Hak Cipta Dilindungi.</p>
            <div class="flex items-center gap-4">
                <a href="#" class="hover:text-primary">Syarat & Ketentuan</a>
                <a href="#" class="hover:text-primary">Kebijakan Privasi</a>
                <a href="#" class="hover:text-primary">Bantuan Pembayaran</a>
            </div>
        </div>
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const apiBaseUrl = document.querySelector('meta[name="api-base-url"]')?.content.replace(/\/$/, '') || '';
            const formatIDR = (num) => {
                return new Intl.NumberFormat('id-ID', {
                    style: 'currency',
                    currency: 'IDR',
                    maximumFractionDigits: 0
                }).format(num);
            };

            const escapeHtml = (str) => {
                if (!str) return '';
                return String(str)
                    .replace(/&/g, "&amp;")
                    .replace(/</g, "&lt;")
                    .replace(/>/g, "&gt;")
                    .replace(/"/g, "&quot;")
                    .replace(/'/g, "&#039;");
            };

            let cart = JSON.parse(localStorage.getItem('linksupply_cart') || '[]');
            const addressStorageKey = @json(auth()->check() ? 'linksupply_addresses_'.auth()->id() : null);
            const loginUrl = @json(route('login'));
            const registerUrl = @json(route('register'));
            let addresses = addressStorageKey ? JSON.parse(localStorage.getItem(addressStorageKey) || '[]') : [];
            let productsData = [];
            let productsLoading = false;
            let productsError = false;
            let productsMessage = '';

            let selectedAddressId = (addresses.find(a => a.isDefault) || addresses[0])?.id || '';

            const emptyView = document.getElementById('emptyCartView');
            const checkoutGrid = document.getElementById('checkoutGrid');

            const renderCartItems = () => {
                if (cart.length === 0) {
                    if (emptyView) emptyView.classList.remove('hidden');
                    if (checkoutGrid) checkoutGrid.classList.add('hidden');
                    return;
                }

                if (emptyView) emptyView.classList.add('hidden');
                if (checkoutGrid) checkoutGrid.classList.remove('hidden');

                const container = document.getElementById('paymentCartItems');
                const countEl = document.getElementById('orderItemCount');
                const subtotalEl = document.getElementById('summarySubtotal');
                const totalEl = document.getElementById('summaryTotal');

                if (productsLoading) {
                    container.innerHTML = '<div class="py-6 text-center text-sm text-gray-500" role="status">Memuat data produk...</div>';
                    return;
                }
                if (productsError) {
                    container.innerHTML = `
                        <div class="py-6 text-center" role="alert">
                            <p class="text-sm text-red-600 mb-3">${escapeHtml(productsMessage)}</p>
                            <button id="btnRetryPaymentProducts" class="text-xs font-semibold text-primary hover:text-primary-dark cursor-pointer">Coba Lagi</button>
                        </div>
                    `;
                    document.getElementById('btnRetryPaymentProducts').addEventListener('click', loadProducts);
                    return;
                }

                let totalCount = 0;
                let subtotal = 0;

                const itemsHtml = cart.map(item => {
                    const product = productsData.find(p => p.id === Number(item.id));

                    if (!product) {
                        return `<div class="py-3 text-sm text-red-600" role="alert">Produk #${escapeHtml(item.id)} tidak ditemukan di katalog. Hapus produk ini dari keranjang.</div>`;
                    }

                    const itemTotal = product.price * item.quantity;
                    totalCount += item.quantity;
                    subtotal += itemTotal;

                    return `
                        <div class="py-3.5 flex items-center gap-3.5">
                            <img src="${escapeHtml(product.image)}" alt="${escapeHtml(product.name)}" class="w-14 h-14 object-cover rounded-lg border border-gray-200 shrink-0">
                            <div class="flex-1 min-w-0">
                                <h3 class="font-bold text-xs sm:text-sm text-gray-900 truncate">${escapeHtml(product.name)}</h3>
                                <div class="text-[11px] text-gray-500 mt-0.5">
                                    ${formatIDR(product.price)} / ${escapeHtml(product.priceUnit)} &times; <strong class="text-gray-800">${item.quantity} ${escapeHtml(product.priceUnit)}</strong>
                                </div>
                            </div>
                            <div class="text-right shrink-0">
                                <div class="font-extrabold text-xs sm:text-sm text-gray-900">${formatIDR(itemTotal)}</div>
                            </div>
                        </div>
                    `;
                }).join('');

                if (container) {
                    container.innerHTML = `<p class="py-2 text-xs text-gray-500" role="status">${escapeHtml(productsMessage)}</p>${itemsHtml}`;
                }
                if (countEl) countEl.textContent = `${totalCount} Item`;
                if (subtotalEl) subtotalEl.textContent = formatIDR(subtotal);
                if (totalEl) totalEl.textContent = formatIDR(subtotal);
            };

            const renderAddresses = () => {
                const list = document.getElementById('paymentAddressList');
                if (!list) return;

                if (!addressStorageKey) {
                    list.innerHTML = `
                        <div class="p-4 text-center text-xs text-gray-500 bg-gray-50 rounded-xl border border-dashed border-gray-300">
                            Masuk atau <a class="font-semibold text-primary hover:underline" href="${registerUrl}">daftar</a> untuk mengelola alamat pengiriman.
                            <a class="font-semibold text-primary hover:underline" href="${loginUrl}">Masuk</a>
                        </div>
                    `;
                    return;
                }

                if (addresses.length === 0) {
                    list.innerHTML = `
                        <div class="p-4 text-center text-xs text-gray-500 bg-gray-50 rounded-xl border border-dashed border-gray-300">
                            Belum ada alamat pengiriman. Silakan tambah alamat baru.
                        </div>
                    `;
                    return;
                }

                list.innerHTML = addresses.map(addr => {
                    const isSelected = addr.id === selectedAddressId;
                    return `
                        <label class="block p-3.5 sm:p-4 rounded-xl border-2 transition-all cursor-pointer ${isSelected ? 'border-primary bg-emerald-50/20 shadow-2xs' : 'border-gray-200 hover:border-gray-300 bg-white'}">
                            <div class="flex items-start gap-3">
                                <input type="radio" name="selectedShippingAddress" value="${addr.id}" ${isSelected ? 'checked' : ''} class="mt-1 text-primary focus:ring-primary h-4 w-4 cursor-pointer">
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-2 mb-1">
                                        <span class="font-bold text-xs sm:text-sm text-gray-900">${escapeHtml(addr.label)}</span>
                                        ${addr.isDefault ? '<span class="text-[10px] font-bold px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 border border-emerald-300">Utama</span>' : ''}
                                    </div>
                                    <div class="text-xs font-semibold text-gray-800">${escapeHtml(addr.recipient)} <span class="text-gray-500 font-normal">(${escapeHtml(addr.phone)})</span></div>
                                    <div class="text-xs text-gray-600 mt-0.5 leading-relaxed">${escapeHtml(addr.street)}</div>
                                    <div class="text-xs text-gray-500 mt-0.5">${escapeHtml(addr.city)}, ${escapeHtml(addr.province)} ${escapeHtml(addr.postalCode || '')}</div>
                                </div>
                            </div>
                        </label>
                    `;
                }).join('');

                list.querySelectorAll('input[name="selectedShippingAddress"]').forEach(radio => {
                    radio.addEventListener('change', (e) => {
                        selectedAddressId = e.target.value;
                        renderAddresses();
                    });
                });
            };

            const loadProducts = async () => {
                productsLoading = true;
                productsError = false;
                productsMessage = '';
                renderCartItems();

                try {
                    const response = await fetch(`${apiBaseUrl}/products`);
                    let result;
                    try {
                        result = await response.json();
                    } catch (error) {
                        throw new Error('Respons API produk bukan JSON yang valid.');
                    }
                    if (!response.ok || !result || typeof result !== 'object' || Array.isArray(result) || result.success !== true || typeof result.message !== 'string' || !Array.isArray(result.data)) {
                        throw new Error(result?.message || `Gagal memuat data produk (HTTP ${response.status}).`);
                    }
                    const requiredFields = ['name', 'priceUnit', 'image'];
                    if (result.data.some(product => (
                        !product ||
                        !Number.isInteger(product.id) ||
                        requiredFields.some(field => typeof product[field] !== 'string') ||
                        !Number.isFinite(product.price)
                    ))) {
                        throw new Error('Format data produk dari API tidak valid.');
                    }
                    productsData = result.data;
                    productsMessage = result.message;
                    productsLoading = false;
                    renderCartItems();
                } catch (error) {
                    console.error('Unable to load the product dataset for checkout.', error);
                    productsLoading = false;
                    productsError = true;
                    productsMessage = error instanceof Error ? error.message : String(error);
                    renderCartItems();
                }
            };

            const toggleBtn = document.getElementById('btnToggleNewAddress');
            const form = document.getElementById('newAddressForm');
            const cancelBtn = document.getElementById('btnCancelNewAddress');
            const cancelBtn2 = document.getElementById('btnCancelNewAddress2');

            const toggleAddressForm = (show) => {
                if (show) {
                    form.classList.remove('hidden');
                    toggleBtn.classList.add('hidden');
                } else {
                    form.classList.add('hidden');
                    toggleBtn.classList.remove('hidden');
                    form.reset();
                }
            };

            if (toggleBtn) toggleBtn.addEventListener('click', () => toggleAddressForm(true));
            if (cancelBtn) cancelBtn.addEventListener('click', () => toggleAddressForm(false));
            if (cancelBtn2) cancelBtn2.addEventListener('click', () => toggleAddressForm(false));

            if (form) {
                form.addEventListener('submit', (e) => {
                    e.preventDefault();
                    const newAddr = {
                        id: 'addr_' + Date.now(),
                        label: document.getElementById('inputLabel').value.trim(),
                        recipient: document.getElementById('inputRecipient').value.trim(),
                        phone: document.getElementById('inputPhone').value.trim(),
                        street: document.getElementById('inputStreet').value.trim(),
                        city: document.getElementById('inputCity').value.trim(),
                        province: document.getElementById('inputProvince').value.trim(),
                        postalCode: document.getElementById('inputPostalCode').value.trim(),
                        isDefault: addresses.length === 0
                    };

                    addresses.unshift(newAddr);
                    selectedAddressId = newAddr.id;
                    localStorage.setItem(addressStorageKey, JSON.stringify(addresses));
                    renderAddresses();
                    toggleAddressForm(false);
                });
            }

            const paymentOptions = document.querySelectorAll('.payment-option');
            paymentOptions.forEach(opt => {
                opt.addEventListener('click', () => {
                    paymentOptions.forEach(o => {
                        o.classList.remove('border-primary', 'bg-emerald-50/30', 'border-2');
                        o.classList.add('border-gray-200', 'bg-white', 'border');
                    });
                    opt.classList.remove('border-gray-200', 'bg-white', 'border');
                    opt.classList.add('border-primary', 'bg-emerald-50/30', 'border-2');
                    const radio = opt.querySelector('input[type="radio"]');
                    if (radio) radio.checked = true;
                });
            });

            const btnBayar = document.getElementById('btnBayarSekarang');
            if (btnBayar) {
                btnBayar.addEventListener('click', async () => {
                    const feedback = document.getElementById('checkoutFeedback');
                    const showFeedback = (message, isError = false) => {
                        feedback.textContent = message;
                        feedback.className = `text-sm rounded-lg p-3 ${isError ? 'bg-red-50 text-red-700 border border-red-200' : 'bg-emerald-50 text-emerald-800 border border-emerald-200'}`;
                    };

                    if (cart.length === 0) {
                        showFeedback('Keranjang Anda kosong. Tambahkan produk sebelum membuat pesanan.', true);
                        return;
                    }
                    if (!addressStorageKey) {
                        showFeedback('Masuk atau daftar untuk menyimpan alamat sebelum membuat pesanan.', true);
                        return;
                    }
                    if (productsLoading || productsError) {
                        showFeedback('Data produk belum siap. Muat ulang data produk lalu coba lagi.', true);
                        return;
                    }

                    const address = addresses.find(item => String(item.id) === String(selectedAddressId));
                    if (!address) {
                        showFeedback('Pilih atau tambahkan alamat pengiriman terlebih dahulu.', true);
                        return;
                    }

                    const paymentMethod = document.querySelector('input[name="paymentMethod"]:checked')?.value;
                    if (!paymentMethod) {
                        showFeedback('Pilih metode pembayaran terlebih dahulu.', true);
                        return;
                    }

                    const label = btnBayar.querySelector('span:last-child');
                    btnBayar.disabled = true;
                    btnBayar.classList.add('opacity-60', 'cursor-wait');
                    if (label) label.textContent = 'Membuat Pesanan...';
                    feedback.classList.add('hidden');

                    try {
                        const orderEndpoint = @json(auth()->check() ? route('checkout.orders.store', [], false) : null) || `${apiBaseUrl}/orders`;
                        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
                        const requestHeaders = {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                        };
                        if (csrfToken) {
                            requestHeaders['X-CSRF-TOKEN'] = csrfToken;
                        }

                        const response = await fetch(orderEndpoint, {
                            method: 'POST',
                            headers: requestHeaders,
                            body: JSON.stringify({
                                items: cart.map(item => ({
                                    product_id: Number(item.id),
                                    quantity: Number(item.quantity),
                                })),
                                recipient_name: address.recipient,
                                recipient_phone: address.phone,
                                shipping_street: address.street,
                                shipping_city: address.city,
                                shipping_province: address.province,
                                shipping_postal_code: address.postalCode || null,
                                payment_method: paymentMethod,
                                logistics_partner_id: document.getElementById('logisticsPartnerSelect')?.value
                                    ? Number(document.getElementById('logisticsPartnerSelect').value)
                                    : null,
                            }),
                        });
                        const result = await response.json();

                        if (!response.ok) {
                            const validationMessage = result.errors
                                ? Object.values(result.errors).flat().join(' ')
                                : result.message;
                            throw new Error(validationMessage || 'Pesanan tidak dapat dibuat. Silakan coba lagi.');
                        }

                        cart = [];
                        localStorage.setItem('linksupply_cart', JSON.stringify(cart));
                        renderCartItems();
                        if (result.tracking_url) {
                            window.location.assign(result.tracking_url);
                            return;
                        }
                        if (paymentMethod === 'instant_pay') {
                            showFeedback(`Pesanan ${result.data.order_number} berhasil! Dana ditahan aman di Rekening SupplyLink (InstantPay Escrow) dan otomatis terbagi ke masing-masing supplier.`);
                        } else {
                            showFeedback(`Pesanan ${result.data.order_number} berhasil dibuat dan berstatus menunggu pembayaran. Pembayaran belum diproses secara otomatis.`);
                        }
                    } catch (error) {
                        showFeedback(error instanceof Error ? error.message : 'Terjadi kesalahan saat membuat pesanan.', true);
                    } finally {
                        btnBayar.disabled = false;
                        btnBayar.classList.remove('opacity-60', 'cursor-wait');
                        if (label) label.textContent = 'Buat Pesanan';
                    }
                });
            }

            if (cart.length > 0) {
                loadProducts();
            } else {
                renderCartItems();
            }
            renderAddresses();
        });
    </script>
    <script type="module" src="{{ asset('js/image-loading.js') }}"></script>
</body>
</html>
