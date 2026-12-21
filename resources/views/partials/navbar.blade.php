<header class="navbar sticky top-0 z-50 w-full bg-white border-b border-gray-200 px-4 sm:px-6 md:px-8 py-2.5 flex flex-wrap md:flex-nowrap items-center justify-between gap-3 shadow-sm">
    <a href="{{ route('catalog.index') }}" class="logo-area flex items-center gap-1 shrink-0 order-1 no-underline">
        <span class="material-symbols-outlined text-primary text-3xl sm:text-4xl select-none">eco</span>
        <div class="brand text-xl sm:text-2xl font-extrabold flex items-center tracking-tight">
            <span class="brand-link text-primary">Link</span><span class="brand-supply text-[#1c1c1c]">Supply.</span>
        </div>
    </a>

    <div class="search-bar flex items-center flex-1 w-full md:w-auto md:max-w-[800px] order-3 md:order-2 my-1 md:my-0 md:mx-4 border border-primary-dark rounded-lg p-0.5 pl-2.5 bg-white shadow-inner focus-within:ring-2 focus-within:ring-primary/20">
        <span class="material-symbols-outlined text-text-muted text-xl select-none">search</span>
        <input type="text" value="{{ request('q', '') }}" placeholder="Cari produk, kategori, atau merek" class="flex-1 border-none bg-transparent py-2 px-2.5 outline-none font-sans text-text-main text-xs sm:text-sm">
        <button type="button" class="btn-cari bg-primary text-white font-medium text-xs sm:text-sm py-2 px-3.5 sm:px-5 rounded-md hover:bg-primary-dark transition-colors duration-200 cursor-pointer shrink-0">Cari</button>
    </div>

    <div class="nav-actions flex items-center gap-3 sm:gap-5 order-2 md:order-3 shrink-0">
        <div class="icon-group flex items-center gap-3 sm:gap-4 text-primary border-r-0 md:border-r border-gray-200 md:pr-4 lg:pr-6">
            <span class="material-symbols-outlined icon-btn cursor-pointer text-xl sm:text-2xl hover:opacity-80 transition-opacity select-none">notifications</span>
            <span class="material-symbols-outlined icon-btn cursor-pointer text-xl sm:text-2xl hover:opacity-80 transition-opacity select-none">shopping_cart</span>
        </div>
        <div class="user-profile flex items-center gap-2 text-primary cursor-pointer select-none hover:opacity-90 transition-opacity" id="userProfileBtn">
            <div class="w-8 h-8 rounded-full bg-emerald-100 text-primary-dark flex items-center justify-center font-bold text-xs border border-border-custom shadow-xs">
                LS
            </div>
            <div class="user-text hidden sm:flex flex-col">
                @auth
                    <span class="text-xs font-bold text-gray-800 leading-tight">{{ auth()->user()->name }}</span>
                    <span class="text-[10px] text-text-muted leading-tight">{{ auth()->user()->email }}</span>
                @else
                    <span class="text-xs font-bold text-gray-800 leading-tight">Profil</span>
                    <span class="text-[10px] text-text-muted leading-tight">Masuk atau daftar</span>
                @endauth
            </div>
        </div>
    </div>
</header>
