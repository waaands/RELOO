@extends('layouts.app')

@section('title', 'Katalog barang kampus — reloo.')

@push('styles')
    @vite('resources/css/reloo-marketplace.css')
@endpush

@section('content')
@php
    $activeCategory = $categories->firstWhere('slug', $filters['category'] ?? '');
    $activeFilterCount = collect([
        $filters['q'] ?? null,
        $filters['category'] ?? null,
        $filters['condition'] ?? null,
        $filters['min_price'] ?? null,
        $filters['max_price'] ?? null,
        $filters['size'] ?? null,
        !empty($filters['verified_only']) ? '1' : null,
    ])->filter(fn ($value) => $value !== null && $value !== '')->count();
    $conditionLabels = [
        'baru_dengan_tag' => 'Like New',
        'terawat_dengan_baik' => 'Sangat Baik',
        'sesuai_kondisi' => 'Vintage / Minus Tipis',
    ];
@endphp

<main class="reference-marketplace" id="kat">
    <div class="wrap kat reloo-catalog-reference">
        <nav class="crumb" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">Beranda</a> / <span>Katalog</span>
            @if ($activeCategory)
                / <span>{{ $activeCategory->name }}</span>
            @endif
        </nav>

        <div class="sh">
            <div>
                <h1>{{ $activeCategory?->name ?? 'Katalog barang kampus' }}</h1>
                <p class="ksub">Semua barang preloved mahasiswa PCR di satu tempat. Saring berdasarkan kategori, harga, kondisi, dan urutan.</p>
            </div>
            <div class="ks">
                <button class="pill kfb filter-toggle" id="kfb" type="button" data-reference-filter-toggle aria-controls="kside" aria-expanded="false">Filter</button>
                <span id="kcnt">{{ number_format($products->total(), 0, ',', '.') }} barang</span>
            </div>
        </div>

        <div class="kl">
            <form method="GET" action="{{ route('catalog.index') }}" class="kside" id="kside" aria-label="Filter katalog">
                @if (!empty($filters['q']))
                    <input type="hidden" name="q" value="{{ $filters['q'] }}">
                @endif

                <div>
                    <h4>Kategori</h4>
                    <select name="category" aria-label="Kategori">
                        <option value="">Semua kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->slug }}" @selected(($filters['category'] ?? '') === $category->slug)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <h4>Kondisi barang</h4>
                    <select name="condition" aria-label="Kondisi barang">
                        <option value="">Semua kondisi</option>
                        @foreach ($conditions as $condition)
                            <option value="{{ $condition->value }}" @selected(($filters['condition'] ?? '') === $condition->value)>
                                {{ $conditionLabels[$condition->value] ?? $condition->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <h4>Rentang harga</h4>
                    <div class="filter-row">
                        <div class="filter-field">
                            <label for="min-price">Minimum</label>
                            <input id="min-price" type="number" min="0" name="min_price" value="{{ $filters['min_price'] ?? '' }}" placeholder="Rp 0">
                        </div>
                        <div class="filter-field">
                            <label for="max-price">Maksimum</label>
                            <input id="max-price" type="number" min="0" name="max_price" value="{{ $filters['max_price'] ?? '' }}" placeholder="Tanpa batas">
                        </div>
                    </div>
                </div>

                <div>
                    <h4>Ukuran</h4>
                    <select name="size" aria-label="Ukuran">
                        <option value="">Semua ukuran</option>
                        @foreach (['S', 'M', 'L', 'XL', 'All Size'] as $size)
                            <option value="{{ $size }}" @selected(($filters['size'] ?? '') === $size)>{{ $size }}</option>
                        @endforeach
                    </select>
                </div>

                <label class="kopt">
                    <input type="checkbox" name="verified_only" value="1" @checked(!empty($filters['verified_only']))>
                    Hanya penjual aktif
                </label>

                <button class="btn" type="submit">Terapkan Filter</button>
                <a class="btn o" href="{{ route('catalog.index') }}">Reset Filter</a>
            </form>

            <div>
                <div class="toolbar">
                    @if ($activeFilterCount > 0)
                        <div class="kchips">
                            @foreach (['q', 'category', 'condition', 'min_price', 'max_price', 'size', 'verified_only'] as $filterName)
                                @if (!empty($filters[$filterName]))
                                    @php
                                        $chipLabel = match ($filterName) {
                                            'q' => 'Cari: '.$filters[$filterName],
                                            'category' => 'Kategori: '.($activeCategory?->name ?? $filters[$filterName]),
                                            'condition' => 'Kondisi: '.($conditionLabels[$filters[$filterName]] ?? $filters[$filterName]),
                                            'min_price' => 'Min Rp '.number_format($filters[$filterName], 0, ',', '.'),
                                            'max_price' => 'Maks Rp '.number_format($filters[$filterName], 0, ',', '.'),
                                            'size' => 'Ukuran: '.$filters[$filterName],
                                            default => 'Penjual aktif',
                                        };
                                    @endphp
                                    <a class="kchip" href="{{ route('catalog.index', request()->except([$filterName, 'page'])) }}">{{ $chipLabel }} <span aria-hidden="true">&times;</span></a>
                                @endif
                            @endforeach
                        </div>
                    @else
                        <span id="cnt">{{ $products->total() }} barang ditemukan</span>
                    @endif

                    <form method="GET" action="{{ route('catalog.index') }}" class="r">
                        @foreach (['q', 'category', 'condition', 'min_price', 'max_price', 'size', 'verified_only'] as $filterName)
                            @if (!empty($filters[$filterName]))
                                <input type="hidden" name="{{ $filterName }}" value="{{ $filters[$filterName] }}">
                            @endif
                        @endforeach
                        <label for="catalog-sort">Urutkan</label>
                        <select id="catalog-sort" name="sort" onchange="this.form.submit()">
                            <option value="latest" @selected(($filters['sort'] ?? 'latest') === 'latest')>Terbaru</option>
                            <option value="cheapest" @selected(($filters['sort'] ?? '') === 'cheapest')>Harga terendah</option>
                            <option value="expensive" @selected(($filters['sort'] ?? '') === 'expensive')>Harga tertinggi</option>
                        </select>
                    </form>
                </div>

                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">Periksa kembali filter yang dipilih.</div>
                @endif

                @if ($products->isEmpty())
                    <div class="empty">
                        <b>Belum ada barang yang cocok.</b><br>
                        Longgarkan filter atau pilih kata kunci lain.
                        <p><a class="pill" href="{{ route('catalog.index') }}">Reset filter</a></p>
                    </div>
                @else
                    <p class="meta">Menampilkan {{ $products->firstItem() }}–{{ $products->lastItem() }} dari {{ $products->total() }} barang</p>
                    <div class="grid kg row-cols-lg-4" data-reloo-product-grid data-reloo-catalog-grid>
                        @foreach ($products as $product)
                            @include('components.product-card', ['product' => $product])
                        @endforeach
                    </div>
                    <div class="pagination">{{ $products->links('pagination::bootstrap-5') }}</div>
                @endif
            </div>
        </div>
    </div>
</main>
@endsection
