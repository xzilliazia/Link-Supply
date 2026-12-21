<!DOCTYPE html>
<html lang="id" class="product-detail-page">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="api-base-url" content="{{ rtrim(config('app.url'), '/') }}/api">
    <title>{{ $product ? $product->name.' | Produk Grosir | Link Supply' : 'Produk tidak ditemukan | Link Supply' }}</title>
    <meta name="description" content="{{ $product ? \Illuminate\Support\Str::limit('Beli '.$product->name.' dari pemasok '.$product->location.'. Cek harga, stok, dan minimum pembelian di Link Supply.', 160) : 'Produk yang Anda cari tidak tersedia. Kunjungi katalog Link Supply untuk melihat produk lainnya.' }}">
    @if ($product)
        <link rel="canonical" href="{{ route('products.show', ['product' => $product->seoSlug()]) }}">
    @else
        <meta name="robots" content="noindex, nofollow">
    @endif
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="{{ asset('css/tailwind.css') }}?v={{ filemtime(public_path('css/tailwind.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v={{ filemtime(public_path('css/style.css')) }}">
</head>
<body class="product-detail-page font-sans text-text-main text-sm antialiased bg-fixed bg-cover bg-center bg-no-repeat min-h-screen" style="background-color: var(--bg-main);">
    <!-- Navbar Begin -->
    @include('partials.navbar')
    <!-- Navbar End -->

    <div class="product-page-shell">
        <main class="product-page-main">
            @if ($product)
                @include('products.partials.detail', ['product' => $product])
            @else
                <div class="product-page__container product-page__content product-page__error-state">
                    <div class="product-page__message" role="alert">
                        <span class="material-symbols-outlined" aria-hidden="true">cloud_off</span>
                        <h1>Produk tidak dapat dimuat</h1>
                        <p>Produk yang Anda cari tidak ditemukan.</p>
                        <a class="product-page__button" href="/">Kembali ke katalog</a>
                    </div>
                </div>
            @endif
        </main>
    </div>
    <!-- Main Wrapper End -->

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
                        <h6 class="text-base font-bold text-[#1c1c1c] mb-4">Tautan Berguna</h6>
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
                        <h6 class="text-base font-bold text-[#1c1c1c] mb-4">Berlangganan Newsletter Kami</h6>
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

    @if ($product)
        <script>
            window.LINKSUPPLY_PRODUCT = {{ Illuminate\Support\Js::from($productData) }};
        </script>
    @endif
    <script type="module" src="{{ asset('js/image-loading.js') }}"></script>
    <script type="module" src="{{ asset('js/app.js') }}"></script>
    <script>
        window.LINKSUPPLY_USER = {{ Illuminate\Support\Js::from(auth()->check() ? [
            'id' => auth()->id(),
            'name' => auth()->user()->name,
            'email' => auth()->user()->email,
            'isAdmin' => auth()->user()->is_admin,
            'isSeller' => auth()->user()->isSeller(),
        ] : null) }};
    </script>
    <script type="module" src="{{ asset('js/product-page.js') }}"></script>
</body>
</html>
