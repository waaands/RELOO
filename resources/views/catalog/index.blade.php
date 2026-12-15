@extends('layouts.app')

@section('title', 'Katalog — RELOO')

@section('content')
@php
    $activeCategoryObj = $categories->firstWhere('slug', $filters['category'] ?? '');
    $activeFilterCount = collect([
        $filters['q'] ?? null,
        $filters['category'] ?? null,
        $filters['condition'] ?? null,
        $filters['min_price'] ?? null,
        $filters['max_price'] ?? null,
        $filters['size'] ?? null,
        ! empty($filters['verified_only']) ? '1' : null,
    ])->filter(fn ($v) => $v !== null && $v !== '')->count();

    $conditionLabels = [
        'baru_dengan_tag' => 'Like New',
        'terawat_dengan_baik' => 'Sangat Baik',
        'sesuai_kondisi' => 'Vintage / Minus Tipis',
    ];
@endphp

<main class="reloo-catalog-page reloo-reference-catalog py-4">
    <div class="container reloo-landing-container pt-1">
        {{-- Breadcrumb & Dynamic Header --}}
        <nav aria-label="Breadcrumb" class="reloo-breadcrumb mb-3">
            <a href="{{ route('home') }}" class="hover-underline-slide">Beranda</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('catalog.index') }}" class="hover-underline-slide">Katalog</a>
            @if ($activeCategoryObj)
                <span aria-hidden="true">/</span>
                <span class="is-current">{{ $activeCategoryObj->name }}</span>
            @endif
        </nav>

        <div class="reloo-catalog-header-row">
            <div>
                <h1 class="reloo-catalog-page-title">
                    {{ $activeCategoryObj ? $activeCategoryObj->name : 'Jelajah Katalog Preloved' }}
                </h1>
                <p class="text-secondary small mb-0">
                    Kurasi barang preloved terawat dari komunitas mahasiswa Politeknik Caltex Riau.
                </p>
            </div>
            <div class="reloo-catalog-count-pill reloo-tabular">
                {{ number_format($products->total(), 0, ',', '.') }} barang ditemukan
            </div>
        </div>

        {{-- Mobile Sticky Filter Trigger --}}
        <div class="d-lg-none mb-3">
            <button type="button" class="btn btn-outline-primary w-100 d-flex align-items-center justify-content-center gap-2 reloo-mobile-filter-trigger" data-reloo-open-filter-sheet>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
                <span>Filter &amp; Urutkan</span>
                @if ($activeFilterCount > 0)
                    <span class="reloo-filter-badge">{{ $activeFilterCount }}</span>
                @endif
            </button>
        </div>

        <div class="reloo-catalog-shell">
            {{-- Left Sticky Filter Sidebar (Desktop >= 992px) --}}
            <aside class="reloo-catalog-sidebar d-none d-lg-block" aria-label="Filter katalog">
                <form method="GET" action="{{ route('catalog.index') }}" class="reloo-filter-card" id="desktopCatalogFilterForm">
                    @if (! empty($filters['q']))
                        <input type="hidden" name="q" value="{{ $filters['q'] }}">
                    @endif
                    <input type="hidden" name="sort" value="{{ $filters['sort'] ?? 'latest' }}">

                    <div class="reloo-filter-card-header">
                        <span class="fw-bold text-dark">Filter Produk</span>
                        @if ($activeFilterCount > 0)
                            <a href="{{ route('catalog.index') }}" class="reloo-filter-clear-link">Reset</a>
                        @endif
                    </div>

                    {{-- Kategori --}}
                    <div class="reloo-filter-group">
                        <h2 class="reloo-filter-group-title">Kategori</h2>
                        <div class="reloo-filter-cat-list">
                            <label class="reloo-filter-cat-option {{ empty($filters['category']) ? 'is-active' : '' }}">
                                <input type="radio" name="category" value="" @checked(empty($filters['category'])) onchange="this.form.submit()">
                                <span class="reloo-filter-cat-dot"></span>
                                <span>Semua Kategori</span>
                            </label>
                            @foreach ($categories as $category)
                                <label class="reloo-filter-cat-option {{ ($filters['category'] ?? '') === $category->slug ? 'is-active' : '' }}">
                                    <input type="radio" name="category" value="{{ $category->slug }}" @checked(($filters['category'] ?? '') === $category->slug) onchange="this.form.submit()">
                                    <span class="reloo-filter-cat-dot"></span>
                                    <span>{{ $category->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    {{-- Kondisi Barang --}}
                    <div class="reloo-filter-group">
                        <h2 class="reloo-filter-group-title">Kondisi Barang</h2>
                        <div class="reloo-filter-cond-list">
                            @foreach ($conditions as $condition)
                                <label class="reloo-custom-check">
                                    <input type="radio" name="condition" value="{{ $condition->value }}" @checked(($filters['condition'] ?? '') === $condition->value) onchange="this.form.submit()">
                                    <span class="reloo-custom-check-box" aria-hidden="true"></span>
                                    <span>{{ $conditionLabels[$condition->value] ?? $condition->label() }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    {{-- Rentang Harga + Preset --}}
                    <div class="reloo-filter-group">
                        <h2 class="reloo-filter-group-title">Rentang Harga</h2>
                        <div class="reloo-price-presets mb-2">
                            <button type="button" class="reloo-preset-pill" data-price-preset="0-100000">&lt; Rp 100rb</button>
                            <button type="button" class="reloo-preset-pill" data-price-preset="100000-250000">100rb – 250rb</button>
                            <button type="button" class="reloo-preset-pill" data-price-preset="250000-">&gt; Rp 250rb</button>
                        </div>
                        <div class="row g-2">
                            <div class="col-6">
                                <input type="number" min="0" name="min_price" value="{{ $filters['min_price'] ?? '' }}" class="form-control form-control-sm reloo-tabular" placeholder="Min Rp">
                            </div>
                            <div class="col-6">
                                <input type="number" min="0" name="max_price" value="{{ $filters['max_price'] ?? '' }}" class="form-control form-control-sm reloo-tabular" placeholder="Max Rp">
                            </div>
                        </div>
                    </div>

                    {{-- Ukuran --}}
                    <div class="reloo-filter-group">
                        <h2 class="reloo-filter-group-title">Ukuran</h2>
                        <div class="reloo-size-grid">
                            @foreach (['S', 'M', 'L', 'XL', 'All Size'] as $sizeOption)
                                <label class="reloo-size-pill {{ ($filters['size'] ?? '') === $sizeOption ? 'is-active' : '' }}">
                                    <input type="radio" name="size" value="{{ $sizeOption }}" @checked(($filters['size'] ?? '') === $sizeOption) onchange="this.form.submit()">
                                    <span>{{ $sizeOption }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    {{-- Toggle Verified Seller --}}
                    <div class="reloo-filter-group border-bottom-0 pb-0">
                        <label class="reloo-switch-row">
                            <div>
                                <span class="d-block small fw-semibold text-dark">Hanya Verified Seller</span>
                                <span class="d-block" style="font-size: .7rem; color: #64748B;">Penjual terverifikasi kampus</span>
                            </div>
                            <input type="checkbox" name="verified_only" value="1" class="reloo-switch-input" @checked(! empty($filters['verified_only'])) onchange="this.form.submit()">
                            <span class="reloo-switch-track" aria-hidden="true"></span>
                        </label>
                    </div>

                    <button type="submit" class="btn btn-primary btn-sm w-100 mt-3">Terapkan Filter</button>
                </form>
            </aside>

            {{-- Right Main Content --}}
            <div class="reloo-catalog-main">
                {{-- Search + Sort + Grid Density Toolbar --}}
                <div class="reloo-catalog-toolbar-v2">
                    <form method="GET" action="{{ route('catalog.index') }}" class="reloo-catalog-search-inline">
                        @foreach (['category', 'condition', 'min_price', 'max_price', 'size', 'verified_only', 'sort'] as $param)
                            @if (! empty($filters[$param]))
                                <input type="hidden" name="{{ $param }}" value="{{ $filters[$param] }}">
                            @endif
                        @endforeach
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#64748B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
                        <input id="catalog-q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" placeholder="Cari jaket, sneakers, atau merek...">
                        <button type="submit" class="btn btn-primary btn-sm px-3">Cari</button>
                    </form>

                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <form method="GET" action="{{ route('catalog.index') }}" class="d-flex align-items-center gap-2">
                            @foreach (['q', 'category', 'condition', 'min_price', 'max_price', 'size', 'verified_only'] as $param)
                                @if (! empty($filters[$param]))
                                    <input type="hidden" name="{{ $param }}" value="{{ $filters[$param] }}">
                                @endif
                            @endforeach
                            <label for="catalog-sort" class="small text-secondary mb-0 d-none d-sm-inline">Urutkan:</label>
                            <select id="catalog-sort" name="sort" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                                <option value="latest" @selected(($filters['sort'] ?? 'latest') === 'latest')>Terbaru</option>
                                <option value="cheapest" @selected(($filters['sort'] ?? '') === 'cheapest')>Harga Terendah</option>
                                <option value="expensive" @selected(($filters['sort'] ?? '') === 'expensive')>Harga Tertinggi</option>
                            </select>
                        </form>

                        {{-- Grid Density Switcher --}}
                        <div class="reloo-density-switcher d-none d-lg-inline-flex" role="group" aria-label="Kepadatan grid">
                            <button type="button" class="reloo-density-btn is-active" data-density-btn="4" title="Tampilan 4 kolom standar" aria-pressed="true">
                                <svg width="15" height="15" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M1 2.5A1.5 1.5 0 0 1 2.5 1h3A1.5 1.5 0 0 1 7 2.5v3A1.5 1.5 0 0 1 5.5 7h-3A1.5 1.5 0 0 1 1 5.5v-3zm8 0A1.5 1.5 0 0 1 10.5 1h3A1.5 1.5 0 0 1 15 2.5v3A1.5 1.5 0 0 1 13.5 7h-3A1.5 1.5 0 0 1 9 5.5v-3zm-8 8A1.5 1.5 0 0 1 2.5 9h3A1.5 1.5 0 0 1 7 10.5v3A1.5 1.5 0 0 1 5.5 15h-3A1.5 1.5 0 0 1 1 13.5v-3zm8 0A1.5 1.5 0 0 1 10.5 9h3a1.5 1.5 0 0 1 1.5 1.5v3a1.5 1.5 0 0 1-1.5 1.5h-3A1.5 1.5 0 0 1 9 13.5v-3z"/></svg>
                            </button>
                            <button type="button" class="reloo-density-btn" data-density-btn="3" title="Tampilan 3 kolom kartu besar" aria-pressed="false">
                                <svg width="15" height="15" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M1 2.5A1.5 1.5 0 0 1 2.5 1h11A1.5 1.5 0 0 1 15 2.5v3A1.5 1.5 0 0 1 13.5 7h-11A1.5 1.5 0 0 1 1 5.5v-3zm0 8A1.5 1.5 0 0 1 2.5 9h11a1.5 1.5 0 0 1 1.5 1.5v3a1.5 1.5 0 0 1-1.5 1.5h-11A1.5 1.5 0 0 1 1 13.5v-3z"/></svg>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Active Filter Chips --}}
                @if ($activeFilterCount > 0)
                    <div class="reloo-active-chips mb-3">
                        @if (! empty($filters['q']))
                            <a href="{{ route('catalog.index', request()->except(['q', 'page'])) }}" class="reloo-active-chip">
                                Kata kunci: {{ $filters['q'] }} <span aria-hidden="true">&times;</span>
                            </a>
                        @endif
                        @if ($activeCategoryObj)
                            <a href="{{ route('catalog.index', request()->except(['category', 'page'])) }}" class="reloo-active-chip">
                                Kategori: {{ $activeCategoryObj->name }} <span aria-hidden="true">&times;</span>
                            </a>
                        @endif
                        @if (! empty($filters['condition']))
                            <a href="{{ route('catalog.index', request()->except(['condition', 'page'])) }}" class="reloo-active-chip">
                                Kondisi: {{ $conditionLabels[$filters['condition']] ?? $filters['condition'] }} <span aria-hidden="true">&times;</span>
                            </a>
                        @endif
                        @if (! empty($filters['min_price']) || ! empty($filters['max_price']))
                            <a href="{{ route('catalog.index', request()->except(['min_price', 'max_price', 'page'])) }}" class="reloo-active-chip">
                                Harga: {{ ! empty($filters['min_price']) ? 'Rp '.number_format($filters['min_price'], 0, ',', '.') : '0' }} – {{ ! empty($filters['max_price']) ? 'Rp '.number_format($filters['max_price'], 0, ',', '.') : 'Maks' }} <span aria-hidden="true">&times;</span>
                            </a>
                        @endif
                        @if (! empty($filters['size']))
                            <a href="{{ route('catalog.index', request()->except(['size', 'page'])) }}" class="reloo-active-chip">
                                Ukuran: {{ $filters['size'] }} <span aria-hidden="true">&times;</span>
                            </a>
                        @endif
                        @if (! empty($filters['verified_only']))
                            <a href="{{ route('catalog.index', request()->except(['verified_only', 'page'])) }}" class="reloo-active-chip">
                                Verified Seller <span aria-hidden="true">&times;</span>
                            </a>
                        @endif
                        <a href="{{ route('catalog.index') }}" class="reloo-clear-all-chips">Hapus Semua</a>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">Periksa kembali filter yang dipilih.</div>
                @endif

                @if ($products->isEmpty())
                    <div class="reloo-empty-state">
                        <div class="reloo-empty-state-icon" aria-hidden="true">
                            <svg width="42" height="42" viewBox="0 0 24 24" fill="none" stroke="#2D6A4F" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/><path d="M8 11h6"/></svg>
                        </div>
                        <h2 class="reloo-empty-state__title">Produk belum ditemukan</h2>
                        <p class="reloo-empty-state__description">Coba kata kunci atau kombinasi filter yang berbeda untuk menemukan item preloved lainnya.</p>
                        <a href="{{ route('catalog.index') }}" class="btn btn-primary px-4">Reset Filter</a>
                    </div>
                @else
                    <p class="small text-secondary mb-3 reloo-tabular">
                        Menampilkan {{ $products->firstItem() }}–{{ $products->lastItem() }} dari {{ $products->total() }} produk
                    </p>
                    <div class="reloo-product-grid reloo-catalog-grid row-cols-lg-4" data-reloo-product-grid data-reloo-catalog-grid>
                        @foreach ($products as $product)
                            @include('components.product-card', ['product' => $product])
                        @endforeach
                    </div>
                    <div class="reloo-pagination mt-4">{{ $products->links('pagination::bootstrap-5') }}</div>
                @endif
            </div>
        </div>
    </div>

    {{-- Mobile Filter Bottom Sheet Drawer (< 992px) --}}
    <div class="reloo-drawer-backdrop" data-reloo-filter-backdrop aria-hidden="true"></div>
    <aside class="reloo-drawer reloo-filter-sheet" role="dialog" aria-modal="true" aria-labelledby="mobileFilterTitle" data-reloo-filter-sheet>
        <div class="reloo-drawer-handle" aria-hidden="true"></div>
        <div class="reloo-drawer-header">
            <h2 class="h6 fw-bold mb-0" id="mobileFilterTitle">Filter &amp; Urutkan</h2>
            <button type="button" class="btn-close" data-reloo-close-filter-sheet aria-label="Tutup filter"></button>
        </div>
        <div class="reloo-drawer-body">
            <form method="GET" action="{{ route('catalog.index') }}" class="d-grid gap-3">
                @if (! empty($filters['q']))
                    <input type="hidden" name="q" value="{{ $filters['q'] }}">
                @endif

                <div>
                    <label class="form-label small fw-bold" for="mobile-sort">Urutkan</label>
                    <select id="mobile-sort" name="sort" class="form-select">
                        <option value="latest" @selected(($filters['sort'] ?? 'latest') === 'latest')>Terbaru</option>
                        <option value="cheapest" @selected(($filters['sort'] ?? '') === 'cheapest')>Harga Terendah</option>
                        <option value="expensive" @selected(($filters['sort'] ?? '') === 'expensive')>Harga Tertinggi</option>
                    </select>
                </div>

                <div>
                    <label class="form-label small fw-bold" for="mobile-category">Kategori</label>
                    <select id="mobile-category" name="category" class="form-select">
                        <option value="">Semua kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->slug }}" @selected(($filters['category'] ?? '') === $category->slug)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="form-label small fw-bold" for="mobile-condition">Kondisi</label>
                    <select id="mobile-condition" name="condition" class="form-select">
                        <option value="">Semua kondisi</option>
                        @foreach ($conditions as $condition)
                            <option value="{{ $condition->value }}" @selected(($filters['condition'] ?? '') === $condition->value)>{{ $conditionLabels[$condition->value] ?? $condition->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label small fw-bold" for="mobile-min-price">Harga Min</label>
                        <input id="mobile-min-price" type="number" min="0" name="min_price" value="{{ $filters['min_price'] ?? '' }}" class="form-control" placeholder="Rp 0">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-bold" for="mobile-max-price">Harga Max</label>
                        <input id="mobile-max-price" type="number" min="0" name="max_price" value="{{ $filters['max_price'] ?? '' }}" class="form-control" placeholder="Tanpa batas">
                    </div>
                </div>

                <div class="d-grid gap-2 mt-2">
                    <button type="submit" class="btn btn-primary">Terapkan Filter</button>
                    <a href="{{ route('catalog.index') }}" class="btn btn-outline-primary">Reset Filter</a>
                </div>
            </form>
        </div>
    </aside>
</main>
@endsection
