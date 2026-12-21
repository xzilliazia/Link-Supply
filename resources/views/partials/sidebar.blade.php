@php
    $navItems = [
        [
            'label' => 'Katalog',
            'route' => route('catalog.index'),
            'active' => request()->routeIs('catalog.index') || request()->routeIs('products.show'),
            'icon' => 'storefront',
        ],
        [
            'label' => 'SenggolSeller',
            'route' => route('senggol.index'),
            'active' => request()->routeIs('senggol.*'),
            'icon' => 'notifications_active',
        ],
        [
            'label' => 'Statistik',
            'route' => route('subscription.index'),
            'active' => request()->routeIs('subscription.*'),
            'icon' => 'monitoring',
        ],
    ];
    $showFilters = $showFilters ?? false;
@endphp

<aside class="app-sidebar custom-scrollbar" aria-label="Menu navigasi">
    <div class="app-sidebar__inner">
        <div class="app-sidebar__section">
            <p class="app-sidebar__heading">Menu</p>
            <nav class="app-sidebar__nav">
                @foreach ($navItems as $item)
                    <a href="{{ $item['route'] }}"
                       class="app-nav-item {{ $item['active'] ? 'is-active' : '' }}"
                       @if ($item['active']) aria-current="page" @endif>
                        <span class="material-symbols-outlined app-nav-item__icon" aria-hidden="true">{{ $item['icon'] }}</span>
                        <span class="app-nav-item__label">{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>
        </div>

        @if ($showFilters)
            <div class="app-sidebar__section app-sidebar__filters">
                <details class="app-filter-dropdown" open>
                    <summary class="app-filter-summary">
                        <span class="app-filter-summary__left">
                            <span class="material-symbols-outlined app-nav-item__icon" aria-hidden="true">tune</span>
                            <span>Filter</span>
                        </span>
                        <span class="material-symbols-outlined app-filter-chevron" aria-hidden="true">expand_more</span>
                    </summary>

                    <div class="app-filter-body">
                        <details class="app-subfilter">
                            <summary class="app-subfilter__summary">
                                <span>Kategori</span>
                                <span class="material-symbols-outlined app-subfilter__chevron" aria-hidden="true">expand_more</span>
                            </summary>
                            <section class="category-pills app-subfilter__list" aria-label="Filter kategori">
                                <span class="py-2 text-xs text-gray-500" role="status">Memuat kategori...</span>
                            </section>
                        </details>

                        <details class="app-subfilter">
                            <summary class="app-subfilter__summary">
                                <span class="app-subfilter__title">
                                    <span>Urutkan</span>
                                    <span id="sortActiveLabel" class="app-subfilter__value">Rekomendasi</span>
                                </span>
                                <span class="material-symbols-outlined app-subfilter__chevron" aria-hidden="true">expand_more</span>
                            </summary>
                            <div id="sortFilterList" class="app-subfilter__list" role="listbox" aria-label="Urutkan produk">
                                <button type="button" class="app-filter-option is-active" data-sort="default">Rekomendasi</button>
                                <button type="button" class="app-filter-option" data-sort="price-low">Harga Terendah</button>
                                <button type="button" class="app-filter-option" data-sort="price-high">Harga Tertinggi</button>
                                <button type="button" class="app-filter-option" data-sort="name-az">Nama A - Z</button>
                                <button type="button" class="app-filter-option" data-sort="name-za">Nama Z - A</button>
                                <button type="button" class="app-filter-option" data-sort="rating-high">Rating Tertinggi</button>
                            </div>
                        </details>

                        <details class="app-subfilter">
                            <summary class="app-subfilter__summary">
                                <span class="app-subfilter__title">
                                    <span>Wilayah</span>
                                    <span id="locationActiveLabel" class="app-subfilter__value">Semua</span>
                                </span>
                                <span class="material-symbols-outlined app-subfilter__chevron" aria-hidden="true">expand_more</span>
                            </summary>
                            <div id="locationFilterList" class="app-subfilter__list" role="listbox" aria-label="Filter wilayah">
                                <span class="py-2 text-xs text-gray-500" role="status">Memuat wilayah...</span>
                            </div>
                        </details>
                    </div>
                </details>
            </div>
        @endif
    </div>
</aside>
