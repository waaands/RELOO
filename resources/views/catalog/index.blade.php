@extends('layouts.app')

@section('title', 'Katalog — RELOO')

@section('content')
<main class="reloo-catalog-home">
    <div class="container reloo-catalog-container">
        <section class="reloo-home-catalog" aria-labelledby="catalog-heading">
            <div class="reloo-catalog-heading">
                <div>
                    <p class="reloo-eyebrow">JELAJAHI RELOO</p>
                    <h1 id="catalog-heading">Katalog preloved.</h1>
                    <p class="reloo-catalog-subtitle">Temukan item yang cocok dan beri kesempatan kedua pada barang favorit.</p>
                </div>
            </div>

            <form method="GET" action="{{ route('catalog.index') }}" class="reloo-catalog-search">
                @foreach (['category', 'condition', 'min_price', 'max_price', 'sort'] as $param)
                    @if (! empty($filters[$param]))
                        <input type="hidden" name="{{ $param }}" value="{{ $filters[$param] }}">
                    @endif
                @endforeach
                <label class="visually-hidden" for="catalog-q">Cari produk</label>
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/></svg>
                <input id="catalog-q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" placeholder="Cari item vintage, brand, atau penjual...">
                <button type="submit">Cari</button>
            </form>

            <nav class="reloo-filter-chips" aria-label="Filter cepat">
                <a class="reloo-filter-chip {{ empty($filters['condition']) && empty($filters['max_price']) && empty($filters['category']) ? 'is-active' : '' }}" href="{{ route('catalog.index', request()->except(['condition', 'max_price', 'category', 'page'])) }}">Semua</a>
                <a class="reloo-filter-chip {{ ($filters['condition'] ?? '') === 'baru_dengan_tag' ? 'is-active' : '' }}" href="{{ route('catalog.index', array_merge(request()->except(['page', 'category', 'max_price']), ['condition' => 'baru_dengan_tag'])) }}">Baru dengan Tag</a>
                <a class="reloo-filter-chip {{ ($filters['condition'] ?? '') === 'terawat_dengan_baik' ? 'is-active' : '' }}" href="{{ route('catalog.index', array_merge(request()->except(['page', 'category', 'max_price']), ['condition' => 'terawat_dengan_baik'])) }}">Sangat Baik</a>
                <a class="reloo-filter-chip {{ ($filters['max_price'] ?? '') == 100000 ? 'is-active' : '' }}" href="{{ route('catalog.index', array_merge(request()->except(['page', 'condition', 'category']), ['max_price' => 100000])) }}">Under 100rb</a>
                <a class="reloo-filter-chip {{ ($filters['q'] ?? '') === 'outerwear' ? 'is-active' : '' }}" href="{{ route('catalog.index', array_merge(request()->except(['page', 'category', 'condition', 'max_price']), ['q' => 'outerwear'])) }}">Outerwear</a>
                <a class="reloo-filter-chip {{ ($filters['q'] ?? '') === 'sneakers' ? 'is-active' : '' }}" href="{{ route('catalog.index', array_merge(request()->except(['page', 'category', 'condition', 'max_price']), ['q' => 'sneakers'])) }}">Sneakers</a>
            </nav>

            <div class="reloo-catalog-toolbar">
                <details class="reloo-advanced-filter">
                    <summary>Filter lainnya</summary>
                    <form method="GET" action="{{ route('catalog.index') }}" class="reloo-advanced-filter-form">
                        @if (! empty($filters['q'])) <input type="hidden" name="q" value="{{ $filters['q'] }}"> @endif
                        <label>Kategori
                            <select name="category">
                                <option value="">Semua kategori</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->slug }}" @selected(($filters['category'] ?? '') === $category->slug)>{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>Kondisi
                            <select name="condition">
                                <option value="">Semua kondisi</option>
                                @foreach ($conditions as $condition)
                                    <option value="{{ $condition->value }}" @selected(($filters['condition'] ?? '') === $condition->value)>{{ $condition->label() }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>Harga minimum
                            <input type="number" min="0" name="min_price" value="{{ $filters['min_price'] ?? '' }}" placeholder="Rp 0">
                        </label>
                        <label>Harga maksimum
                            <input type="number" min="0" name="max_price" value="{{ $filters['max_price'] ?? '' }}" placeholder="Tanpa batas">
                        </label>
                        <input type="hidden" name="sort" value="{{ $filters['sort'] ?? 'latest' }}">
                        <button type="submit">Terapkan</button>
                    </form>
                </details>
                <form method="GET" action="{{ route('catalog.index') }}" class="reloo-sort-form">
                    @foreach (['q', 'category', 'condition', 'min_price', 'max_price'] as $param)
                        @if (! empty($filters[$param])) <input type="hidden" name="{{ $param }}" value="{{ $filters[$param] }}"> @endif
                    @endforeach
                    <label for="catalog-sort">Urutkan:</label>
                    <select id="catalog-sort" name="sort" onchange="this.form.submit()">
                        <option value="latest" @selected(($filters['sort'] ?? 'latest') === 'latest')>Terbaru</option>
                        <option value="cheapest" @selected(($filters['sort'] ?? '') === 'cheapest')>Harga Terendah</option>
                        <option value="expensive" @selected(($filters['sort'] ?? '') === 'expensive')>Harga Tertinggi</option>
                    </select>
                </form>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger" role="alert">Periksa kembali filter yang dipilih.</div>
            @endif

            @if ($products->isEmpty())
                <x-empty-state
                    icon="search"
                    title="Produk belum ditemukan"
                    description="Coba kata kunci atau filter yang berbeda untuk menemukan item preloved lainnya."
                    action-label="Reset Filter"
                    :action-href="route('catalog.index')"
                />
            @else
                <p class="reloo-result-count">Menampilkan {{ $products->firstItem() }}–{{ $products->lastItem() }} dari {{ $products->total() }} produk</p>
                <div class="reloo-product-grid reloo-stagger-grid" data-reloo-product-grid>
                    @foreach ($products as $product)
                        @include('components.product-card', ['product' => $product])
                    @endforeach
                </div>
                <div class="reloo-pagination">{{ $products->links('pagination::bootstrap-5') }}</div>
            @endif
        </section>
    </div>
</main>
@endsection
