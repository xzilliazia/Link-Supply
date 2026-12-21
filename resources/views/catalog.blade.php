<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="api-base-url" content="{{ rtrim(config('app.url'), '/') }}/api">
    <title>Produk Grosir Pertanian dan Perikanan | Link Supply</title>
    <meta name="description" content="Temukan produk pertanian dan perikanan grosir dari pemasok lokal. Bandingkan harga, stok, minimum pesanan, dan lokasi pemasok di Link Supply.">
    <link rel="canonical" href="{{ route('catalog.index') }}">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    
    <link rel="stylesheet" href="{{ asset('css/tailwind.css') }}?v={{ filemtime(public_path('css/tailwind.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v={{ filemtime(public_path('css/style.css')) }}">
</head>
<body class="has-sidebar-shell font-sans text-text-main text-sm antialiased bg-fixed bg-cover bg-center bg-no-repeat min-h-screen" style="background-color: var(--bg-main);">

    <div id="pageLoader" class="page-loader" role="status" aria-live="polite">
        <span class="page-loader__spinner" aria-hidden="true"></span>
        <p>Memuat katalog...</p>
    </div>

    <section id="pageTimeoutError" class="page-timeout" role="alertdialog" aria-modal="true" aria-labelledby="pageTimeoutTitle" aria-describedby="pageTimeoutMessage" hidden>
        <span class="material-symbols-outlined page-timeout__icon" aria-hidden="true">wifi_off</span>
        <h1 id="pageTimeoutTitle">Katalog belum dapat dimuat</h1>
        <p id="pageTimeoutMessage">Periksa koneksi Anda, lalu coba lagi.</p>
        <button id="pageTimeoutRetry" class="bg-primary hover:bg-primary-dark text-white font-semibold py-2.5 px-5 rounded-lg transition-colors cursor-pointer" type="button">Coba lagi</button>
    </section>
    <script>
        document.getElementById('pageTimeoutRetry')?.addEventListener('click', () => {
            const loader = document.getElementById('pageLoader');
            const loaderMessage = loader?.querySelector('p');
            const timeoutError = document.getElementById('pageTimeoutError');

            timeoutError?.setAttribute('hidden', '');
            loader?.classList.remove('is-hidden');
            loader?.setAttribute('aria-hidden', 'false');
            if (loaderMessage) loaderMessage.textContent = 'Memuat katalog...';
            window.location.reload();
        });

        window.pageLoadTimeoutId = window.setTimeout(() => {
            if (typeof window.handlePageLoadTimeout === 'function') {
                window.handlePageLoadTimeout();
                return;
            }

            document.getElementById('pageLoader')?.classList.add('is-hidden');
            document.getElementById('pageTimeoutError')?.removeAttribute('hidden');
        }, 15000);
    </script>

    <!-- Navbar Begin -->
    @include('partials.navbar')

    <div class="app-shell">
        @include('partials.sidebar', ['showFilters' => true])
        <div class="app-shell__content custom-scrollbar wrapper w-full relative">
            <main class="main-content p-3 sm:p-5 md:p-8 pb-12">
            <section class="catalog-heading mb-5" aria-labelledby="catalogHeading">
                <h1 id="catalogHeading">Pasokan untuk kebutuhan usaha Anda</h1>
                <p>Temukan produk dan bandingkan penawaran dari pemasok lokal.</p>
            </section>

            <div class="product-area">
                <div class="grid-container grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6 gap-2.5 sm:gap-3 mb-5" id="productGrid">
                    @foreach ($catalogProducts as $index => $product)
                        <a href="{{ route('products.show', ['product' => $product->seoSlug()]) }}" class="product-card bg-white border border-gray-200 rounded-xl overflow-hidden flex flex-col shadow-xs card-fade-in{{ $index >= 24 ? ' hidden-by-see-all' : '' }}" aria-label="Lihat detail {{ $product->name }}">
                            <article class="flex flex-col flex-1">
                                <div class="card-img-wrap relative aspect-square w-full overflow-hidden bg-gray-100 group/img">
                                    <img src="{{ $product->optimizedImageUrl() }}" alt="{{ $product->name }}" width="400" height="400" class="w-full h-full object-cover" loading="lazy" decoding="async">
                                </div>
                                <div class="card-body p-3 flex flex-col flex-1 gap-2">
                                    <h2 class="product-title font-medium text-gray-800 text-xs sm:text-sm leading-snug line-clamp-2 hover:text-primary transition-colors" title="{{ $product->name }}">
                                        {{ $product->name }}
                                    </h2>
                                    @if ($product->seller)
                                        <p class="truncate text-[10px] font-semibold text-emerald-700" title="Seller: {{ $product->seller->name }}">Seller: {{ $product->seller->name }}</p>
                                    @endif
                                    <div class="card-meta flex justify-between items-center text-[11px] sm:text-xs text-text-muted">
                                        <span class="flex items-center gap-1">
                                            <span class="material-symbols-outlined text-sm" aria-hidden="true">location_on</span>
                                            <span class="truncate max-w-[120px]" title="{{ $product->location }}">{{ \Illuminate\Support\Str::before($product->location, ',') }}</span>
                                        </span>
                                        <span class="flex items-center gap-0.5 text-amber-500 font-semibold">
                                            <span class="material-symbols-outlined text-sm text-amber-400" aria-hidden="true" style="font-variation-settings: 'FILL' 1;">star</span>
                                            {{ $product->rating }}
                                        </span>
                                    </div>
                                    <div class="price-row mt-auto pt-1">
                                        <div class="text-primary-dark font-extrabold text-base sm:text-lg">
                                            Rp {{ number_format($product->price, 0, ',', '.') }} <span class="text-[11px] text-gray-500 font-normal">/{{ $product->price_unit }}</span>
                                        </div>
                                        <p class="product-card__minimum">Minimum {{ number_format($product->min_order, 0, ',', '.') }} {{ $product->min_order_unit }}</p>
                                    </div>
                                </div>
                            </article>
                        </a>
                    @endforeach
                </div>

                <!-- See All Button -->
                <div class="see-all-container flex justify-center items-center mt-3.5 mb-9" @if ($catalogProducts->count() <= 24) style="display:none" @endif>
                    <button class="btn-see-all inline-flex items-center gap-2 bg-white border-[1.5px] border-primary text-primary hover:bg-primary hover:text-white font-bold text-xs sm:text-sm py-2.5 px-6 rounded-md shadow-xs hover:shadow-md hover:-translate-y-0.5 active:translate-y-0 transition-all duration-200 cursor-pointer" id="btnSeeAll">
                        <span>Lihat Semua Produk</span>
                        <span class="material-symbols-outlined text-lg transition-transform duration-300">expand_more</span>
                    </button>
                </div>
            </div>
            </main>

    <!-- Footer Section Begin -->
    <footer class="footer bg-[#f3f6fa] pt-12 sm:pt-16 pb-0 border-t border-[#e1e7ec] w-full">
        <div class="footer-container w-full max-w-[1400px] mx-auto px-4 sm:px-6 md:px-8">
            <div class="footer-row flex flex-col md:flex-row flex-wrap justify-between gap-8 mb-10">
                <!-- Col 1: About -->
                <div class="footer-col footer-col-about flex-1 min-w-[260px] max-w-sm">
                    <div class="footer__about">
                        <div class="footer__about__logo mb-4">
                            <a href="/" class="brand inline-flex items-center text-2xl font-extrabold tracking-tight">
                                <span class="brand-link text-primary">Link</span><span class="brand-supply text-[#1c1c1c]">Supply</span>
                            </a>
                        </div>
                        <ul class="space-y-2 text-sm text-[#1c1c1c]">
                            <li>Informasi kontak belum tersedia.</li>
                        </ul>
                    </div>
                </div>

                <!-- Col 2: Useful Links -->
                <div class="footer-col footer-col-links flex-1 min-w-[280px] max-w-md">
                    <div class="footer__widget">
                        <h2 class="text-base font-bold text-[#1c1c1c] mb-4">Tautan Berguna</h2>
                        <div class="footer__widget__links grid grid-cols-2 gap-4">
                            <ul class="space-y-2 text-sm">
                                <li><a href="#" class="text-[#1c1c1c] hover:text-primary hover:translate-x-1 inline-block transition-all duration-150">Tentang Kami</a></li>
                                <li><a href="#" class="text-[#1c1c1c] hover:text-primary hover:translate-x-1 inline-block transition-all duration-150">Tentang Toko Kami</a></li>
                                <li><a href="#" class="text-[#1c1c1c] hover:text-primary hover:translate-x-1 inline-block transition-all duration-150">Belanja Aman</a></li>
                                <li><a href="#" class="text-[#1c1c1c] hover:text-primary hover:translate-x-1 inline-block transition-all duration-150">Informasi Pengiriman</a></li>
                                <li><a href="#" class="text-[#1c1c1c] hover:text-primary hover:translate-x-1 inline-block transition-all duration-150">Kebijakan Privasi</a></li>
                                <li><a href="{{ route('sitemap') }}" class="text-[#1c1c1c] hover:text-primary hover:translate-x-1 inline-block transition-all duration-150">Peta Situs</a></li>
                            </ul>
                            <ul class="space-y-2 text-sm">
                                <li><a href="#" class="text-[#1c1c1c] hover:text-primary hover:translate-x-1 inline-block transition-all duration-150">Siapa Kami</a></li>
                                <li><a href="#" class="text-[#1c1c1c] hover:text-primary hover:translate-x-1 inline-block transition-all duration-150">Layanan Kami</a></li>
                                <li><a href="#" class="text-[#1c1c1c] hover:text-primary hover:translate-x-1 inline-block transition-all duration-150">Proyek</a></li>
                                <li><a href="#" class="text-[#1c1c1c] hover:text-primary hover:translate-x-1 inline-block transition-all duration-150">Kontak</a></li>
                                <li><a href="#" class="text-[#1c1c1c] hover:text-primary hover:translate-x-1 inline-block transition-all duration-150">Inovasi</a></li>
                                <li><a href="#" class="text-[#1c1c1c] hover:text-primary hover:translate-x-1 inline-block transition-all duration-150">Testimoni</a></li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Col 3: Newsletter & Social -->
                <div class="footer-col footer-col-newsletter flex-1 min-w-[260px] max-w-sm">
                    <div class="footer__widget">
                        <h2 class="text-base font-bold text-[#1c1c1c] mb-4">Berlangganan Newsletter Kami</h2>
                        <p class="text-sm text-[#1c1c1c] mb-5 leading-relaxed">Dapatkan info terbaru tentang produk dan penawaran spesial via email.</p>
                        <form action="#" class="footer__newsletter__form flex mb-6 w-full" onsubmit="event.preventDefault();">
                            <input type="email" placeholder="Masukkan email Anda" required class="w-full text-sm px-4 py-3 text-[#1c1c1c] h-11 border border-[#e1e7ec] rounded-l outline-none bg-white focus:border-primary">
                            <button type="submit" class="site-btn btn-subscribe bg-primary hover:bg-primary-dark text-white font-bold text-xs tracking-wider px-5 rounded-r cursor-pointer whitespace-nowrap transition-colors">LANGGANAN</button>
                        </form>
                        <div class="footer__widget__social flex items-center gap-3">
                            <a href="#" aria-label="Facebook" class="w-10 h-10 inline-flex items-center justify-center text-[#404040] hover:text-white border border-[#e1e7ec] rounded-full bg-white hover:bg-primary hover:border-primary hover:-translate-y-0.5 transition-all shadow-xs"><i class="fa fa-facebook"></i></a>
                            <a href="#" aria-label="Instagram" class="w-10 h-10 inline-flex items-center justify-center text-[#404040] hover:text-white border border-[#e1e7ec] rounded-full bg-white hover:bg-primary hover:border-primary hover:-translate-y-0.5 transition-all shadow-xs"><i class="fa fa-instagram"></i></a>
                            <a href="#" aria-label="Twitter" class="w-10 h-10 inline-flex items-center justify-center text-[#404040] hover:text-white border border-[#e1e7ec] rounded-full bg-white hover:bg-primary hover:border-primary hover:-translate-y-0.5 transition-all shadow-xs"><i class="fa fa-twitter"></i></a>
                            <a href="#" aria-label="Pinterest" class="w-10 h-10 inline-flex items-center justify-center text-[#404040] hover:text-white border border-[#e1e7ec] rounded-full bg-white hover:bg-primary hover:border-primary hover:-translate-y-0.5 transition-all shadow-xs"><i class="fa fa-pinterest"></i></a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer Bottom -->
            <div class="footer__bottom border-t border-[#e5eaef] py-6 flex flex-col sm:flex-row justify-between items-center gap-4">
                <div class="footer__copyright__text text-sm text-[#1c1c1c]">
                    <p>Copyright &copy;2026 Hak Cipta Dilindungi</p>
                </div>
                <div class="footer__copyright__payment flex items-center gap-3.5 flex-wrap">
                    <span class="pay-badge inline-flex items-center justify-center">
                        <picture>
                            <source srcset="{{ asset('assets/images/gopay-seeklogo.webp') }}" type="image/webp">
                            <img src="{{ asset('assets/images/gopay-seeklogo.png') }}" alt="GoPay" width="150" height="34" class="h-7 w-auto max-w-[75px] object-contain" loading="lazy" decoding="async">
                        </picture>
                    </span>
                    <span class="pay-badge inline-flex items-center justify-center">
                        <picture>
                            <source srcset="{{ asset('assets/images/shopeepay.webp') }}" type="image/webp">
                            <img src="{{ asset('assets/images/shopeepay.png') }}" alt="ShopeePay" width="150" height="66" class="h-7 w-auto max-w-[75px] object-contain" loading="lazy" decoding="async">
                        </picture>
                    </span>
                    <span class="pay-badge inline-flex items-center justify-center">
                        <picture>
                            <source srcset="{{ asset('assets/images/alfamart-seeklogo.webp') }}" type="image/webp">
                            <img src="{{ asset('assets/images/alfamart-seeklogo.png') }}" alt="Alfamart" width="150" height="68" class="h-7 w-auto max-w-[75px] object-contain" loading="lazy" decoding="async">
                        </picture>
                    </span>
                </div>
            </div>
        </div>
    </footer>
    <!-- Footer Section End -->
        </div>
    </div>
    <!-- Main Wrapper End -->

    <!-- Link Interactive Application Script -->
    <script>
        window.LINKSUPPLY_PRODUCTS = {{ Illuminate\Support\Js::from($catalogProductData) }};
        window.LINKSUPPLY_USER = {{ Illuminate\Support\Js::from(auth()->check() ? [
            'id' => auth()->id(),
            'name' => auth()->user()->name,
            'email' => auth()->user()->email,
            'isAdmin' => auth()->user()->is_admin,
            'isSeller' => auth()->user()->isSeller(),
        ] : null) }};
    </script>
    <script type="module" src="{{ asset('js/image-loading.js') }}"></script>
    <script type="module" src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}"></script>
</body>
</html>
