@extends('layouts.app')

@section('title', 'Katalog — RELOO')

@section('content')
<main class="container py-5">
    <x-page-header
        eyebrow="Marketplace mahasiswa PCR"
        title="Temukan barang pilihanmu"
        description="Gunakan pencarian dan filter untuk menemukan barang yang kamu butuhkan."
    >
        <x-slot:actions>
            @auth
                @if (! auth()->user()->isAdminOperator())
                    <a href="{{ route('my-products.create') }}" class="btn btn-primary">+ Pasang produk</a>
                @endif
            @endauth
        </x-slot:actions>
    </x-page-header>

    <div class="row g-4">
        <aside class="col-lg-3">
            <form method="GET" action="{{ route('catalog.index') }}" class="card surface-card reloo-card catalog-filter-card p-3 p-md-4">
                @if (! empty($filters['q']))
                    <input type="hidden" name="q" value="{{ $filters['q'] }}">
                @endif
                <h2 class="h6 fw-bold mb-3">Filter Produk</h2>

                <div class="mb-3">
                    <label for="category" class="form-label small fw-semibold">Kategori</label>
                    <select id="category" name="category" class="form-select">
                        <option value="">Semua kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->slug }}" @selected(($filters['category'] ?? '') === $category->slug)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label for="condition" class="form-label small fw-semibold">Kondisi</label>
                    <select id="condition" name="condition" class="form-select">
                        <option value="">Semua kondisi</option>
                        @foreach ($conditions as $condition)
                            <option value="{{ $condition->value }}" @selected(($filters['condition'] ?? '') === $condition->value)>{{ $condition->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Rentang Harga (Rp)</label>
                    <div class="row g-2">
                        <div class="col-6">
                            <input id="min_price" name="min_price" type="number" min="0" value="{{ $filters['min_price'] ?? '' }}" class="form-control" placeholder="Min">
                        </div>
                        <div class="col-6">
                            <input id="max_price" name="max_price" type="number" min="0" value="{{ $filters['max_price'] ?? '' }}" class="form-control" placeholder="Maks">
                        </div>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="sort" class="form-label small fw-semibold">Urutkan</label>
                    <select id="sort" name="sort" class="form-select">
                        <option value="latest" @selected(($filters['sort'] ?? 'latest') === 'latest')>Terbaru</option>
                        <option value="cheapest" @selected(($filters['sort'] ?? '') === 'cheapest')>Termurah</option>
                        <option value="expensive" @selected(($filters['sort'] ?? '') === 'expensive')>Termahal</option>
                    </select>
                </div>

                <div class="d-grid gap-2">
                    <button class="btn btn-primary" type="submit">Terapkan Filter</button>
                    <a href="{{ route('catalog.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                </div>
            </form>
        </aside>

        <section class="col-lg-9">
            <form method="GET" action="{{ route('catalog.index') }}" class="card surface-card reloo-card catalog-search-card mb-4">
                @foreach (['category', 'condition', 'min_price', 'max_price', 'sort'] as $param)
                    @if (! empty($filters[$param]))
                        <input type="hidden" name="{{ $param }}" value="{{ $filters[$param] }}">
                    @endif
                @endforeach
                <div class="d-flex gap-2">
                    <label class="visually-hidden" for="q">Cari produk</label>
                    <input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="Cari produk berdasarkan judul...">
                    <button class="btn btn-primary btn-search px-4" type="submit">Cari</button>
                </div>
            </form>

            @if ($errors->any())
                <div class="alert alert-danger" role="alert">Periksa kembali filter yang dipilih.</div>
            @endif

            @if ($products->isEmpty())
                <x-empty-state
                    icon="search"
                    title="Produk belum ditemukan"
                    description="Coba kata kunci atau filter yang berbeda."
                />
            @else
                <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3 g-md-4 catalog-product-grid">
                    @foreach ($products as $product)
                        <div class="col">@include('components.product-card', ['product' => $product])</div>
                    @endforeach
                </div>
                <div class="mt-4">{{ $products->links('pagination::bootstrap-5') }}</div>
            @endif
        </section>
    </div>
</main>
@endsection
