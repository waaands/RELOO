@extends('layouts.app')

@section('title', 'reloo. — Thrift & Preloved Kampus PCR')

@section('content')
<main class="reloo-reference-home">
    <div class="w reloo-landing-container">
        <section class="reloo-reference-hero" aria-labelledby="home-title">
            <div class="reloo-reference-hero-copy">
                <span class="reloo-reference-eyebrow">Jual beli sesama mahasiswa PCR</span>
                <h1 id="home-title">Barang bekas kampus, <mark>masih bagus</mark>. Ketemu di gerbang.</h1>
                <p>Jaket, kalkulator, sepatu, buku, dan kebutuhan kuliah preloved dari mahasiswa Politeknik Caltex Riau.</p>
                <div class="reloo-reference-actions">
                    <a class="reloo-v2-btn k" href="{{ route('catalog.index') }}">Jelajahi Barang</a>
                    <a class="reloo-v2-btn" href="{{ route('my-products.create') }}">Jual Barang</a>
                    <a class="reloo-reference-text-link" href="{{ route('catalog.index') }}">Lihat Produk <span aria-hidden="true">&rarr;</span></a>
                </div>
                <div class="reloo-reference-points">
                    <span><svg class="ic" aria-hidden="true"><use href="#pin"/></svg> COD area kampus</span>
                    <span><svg class="ic" aria-hidden="true"><use href="#chat"/></svg> Chat dan nego langsung</span>
                    <span><svg class="ic" aria-hidden="true"><use href="#shield"/></svg> Komunitas mahasiswa PCR</span>
                </div>
            </div>

            <div class="reloo-reference-showcase" aria-label="Barang terbaru">
                @forelse ($latestProducts->take(3) as $product)
                    @php
                        $heroImage = $product->images->firstWhere('is_primary', true) ?? $product->images->first();
                        $categorySlug = \Illuminate\Support\Str::lower($product->category?->slug ?? '');
                        $iconType = match (true) {
                            str_contains($categorySlug, 'pria') => 'pria',
                            str_contains($categorySlug, 'wanita') => 'wanita',
                            str_contains($categorySlug, 'sepatu') => 'sepatu',
                            str_contains($categorySlug, 'tas') => 'tas',
                            str_contains($categorySlug, 'elektronik') => 'elektronik',
                            str_contains($categorySlug, 'hobi') => 'hobi',
                            str_contains($categorySlug, 'buku') => 'buku',
                            str_contains($categorySlug, 'rumah') => 'rumah',
                            default => 'untukmu',
                        };
                    @endphp
                    <a
                        class="reloo-reference-showcase-card"
                        href="{{ route('products.show', $product) }}"
                        style="--card-index: {{ $loop->index }}; --card-top: {{ 28 + ($loop->index * 34) }}px; --card-left: {{ 50 + (($loop->index - 1) * 3) }}%; --card-angle: {{ ($loop->index - 1) * 4 }}deg"
                    >
                        <span class="reloo-reference-showcase-image">
                            @if ($heroImage)
                                <img src="{{ $heroImage->url() }}" alt="" loading="lazy">
                            @else
                                <x-category-vector :type="$iconType" />
                            @endif
                        </span>
                        <span class="reloo-reference-showcase-info">
                            <span class="reloo-reference-showcase-title">{{ $product->title }}</span>
                            <span class="reloo-reference-showcase-meta">{{ $product->condition?->label() ?? 'Preloved' }} · Kampus PCR</span>
                            <strong>Rp {{ number_format($product->price, 0, ',', '.') }}</strong>
                        </span>
                    </a>
                @empty
                    <div class="reloo-reference-showcase-empty">
                        <x-category-vector type="untukmu" />
                        <strong>Barang pilihan kampus</strong>
                        <span>Produk terbaru akan tampil di sini.</span>
                    </div>
                @endforelse
            </div>
        </section>

        <section class="reloo-reference-section" aria-labelledby="home-categories-title">
            <div class="reloo-reference-section-heading">
                <div>
                    <span class="reloo-reference-eyebrow">Temukan yang kamu cari</span>
                    <h2 id="home-categories-title">Jelajahi kategori</h2>
                </div>
                <a class="reloo-reference-text-link" href="{{ route('catalog.index') }}">Semua kategori <span aria-hidden="true">&rarr;</span></a>
            </div>

            <div class="reloo-reference-categories">
                @foreach ($categories as $category)
                    @php
                        $slug = \Illuminate\Support\Str::lower($category->slug);
                        $iconType = match (true) {
                            str_contains($slug, 'pria') => 'pria',
                            str_contains($slug, 'wanita') => 'wanita',
                            str_contains($slug, 'sepatu') => 'sepatu',
                            str_contains($slug, 'tas') => 'tas',
                            str_contains($slug, 'elektronik') => 'elektronik',
                            str_contains($slug, 'hobi') => 'hobi',
                            str_contains($slug, 'buku') => 'buku',
                            str_contains($slug, 'rumah') => 'rumah',
                            default => 'untukmu',
                        };
                    @endphp
                    <a class="reloo-reference-category" href="{{ route('catalog.index', ['category' => $category->slug]) }}">
                        <span class="reloo-reference-category-icon"><x-category-vector :type="$iconType" /></span>
                        <span>{{ $category->name }}</span>
                    </a>
                @endforeach
            </div>
        </section>

        <section class="reloo-reference-section" id="rekomendasi-produk" aria-labelledby="latest-products-title">
            <div class="reloo-reference-section-heading">
                <div>
                    <span class="reloo-reference-eyebrow">Temuan terbaru dari kampus</span>
                    <h2 id="latest-products-title">Baru diposting</h2>
                </div>
                <a class="reloo-reference-text-link" href="{{ route('catalog.index') }}">Lihat semua barang <span aria-hidden="true">&rarr;</span></a>
            </div>

            @if ($latestProducts->isEmpty())
                <x-empty-state
                    icon="search"
                    title="Belum ada produk aktif"
                    description="Produk baru akan muncul di sini setelah penjual mulai berjualan di RELOO."
                    action-label="Jelajahi Katalog"
                    :action-href="route('catalog.index')"
                />
            @else
                <div class="reloo-product-grid" data-reloo-product-grid>
                    @foreach ($latestProducts as $product)
                        @include('components.product-card', ['product' => $product])
                    @endforeach
                </div>
            @endif
        </section>

        <section class="reloo-reference-cod" id="cod" aria-labelledby="cod-title">
            <div>
                <span class="reloo-reference-eyebrow">Transaksi lebih nyaman</span>
                <h2 id="cod-title">Ketemu langsung di kampus PCR.</h2>
                <p>Atur waktu dan titik temu lewat chat. Periksa kondisi barang sebelum menyelesaikan transaksi.</p>
            </div>
            <a class="reloo-v2-btn k" href="{{ route('catalog.index') }}">Cari barang untuk COD</a>
        </section>
    </div>
</main>
@endsection
