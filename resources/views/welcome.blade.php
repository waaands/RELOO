@extends('layouts.app')

@section('title', 'RELOO — Fashion Preloved Pilihan')

@section('content')
<main class="reloo-catalog-home">
    <div class="container reloo-catalog-container">
        {{-- Modular Bento Hero with Interactive 3D Showcase --}}
        <section class="reloo-bento-hero reloo-animate-in" aria-labelledby="home-hero-heading">
            <div class="reloo-bento-main">
                <div>
                    <span class="reloo-bento-eyebrow">
                        <x-reloo-icon name="badge-check" :size="14" />
                        PRELOVED, READY TO RELOVE
                    </span>
                    <h1 id="home-hero-heading" class="reloo-bento-title">
                        Temukan gaya <span>preloved</span> pilihan kampus.
                    </h1>
                    <p class="reloo-bento-lead">
                        Jual dan temukan fashion terawat dari komunitas mahasiswa Politeknik Caltex Riau. Negosiasi langsung via chat, cek kondisi barang, dan COD aman di area kampus.
                    </p>
                </div>

                <div class="reloo-bento-actions">
                    <a href="{{ route('catalog.index') }}" class="btn btn-primary px-4">
                        Jelajahi Katalog
                    </a>
                    @auth
                        @if (auth()->user()->role === \App\Enums\UserRole::User)
                            <a href="{{ route('my-products.create') }}" class="btn btn-outline-primary px-4">
                                + Mulai Jual Barang
                            </a>
                        @endif
                    @else
                        <a href="{{ route('register') }}" class="btn btn-outline-primary px-4">
                            Gabung Komunitas
                        </a>
                    @endauth
                </div>
            </div>

            <div class="reloo-bento-side">
                <div class="reloo-tilt-stage">
                    <div class="reloo-interactive-showcase" data-reloo-tilt>
                        <div class="reloo-showcase-badges reloo-showcase-layer">
                            <span class="reloo-showcase-pill">
                                <x-reloo-icon name="shopping-bag" :size="14" />
                                Kurasi Mahasiswa PCR
                            </span>
                            <span class="badge rounded-pill text-bg-warning">COD Kampus</span>
                        </div>

                        <div class="reloo-showcase-visual reloo-showcase-layer">
                            <div class="reloo-showcase-illustration" aria-hidden="true">
                                <x-reloo-icon name="tags" :size="32" />
                            </div>
                            <div>
                                <h2 class="h6 fw-bold mb-1">Transaksi Lebih Tenang</h2>
                                <p class="small text-secondary mb-0">
                                    Komunikasikan detail ukuran, minus pemakaian, dan titik temu kampus sebelum checkout.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="reloo-bento-mini-grid">
                    <div class="reloo-bento-card">
                        <span class="reloo-bento-card__icon" aria-hidden="true">
                            <x-reloo-icon name="message-circle" :size="18" />
                        </span>
                        <div class="reloo-bento-card__copy">
                            <strong>Chat &amp; Nego</strong>
                            <span>Langsung dengan penjual</span>
                        </div>
                    </div>
                    <div class="reloo-bento-card">
                        <span class="reloo-bento-card__icon" aria-hidden="true">
                            <x-reloo-icon name="badge-check" :size="18" />
                        </span>
                        <div class="reloo-bento-card__copy">
                            <strong>Kualitas Terjaga</strong>
                            <span>Foto asli &amp; transparan</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="reloo-home-catalog" aria-labelledby="home-products-heading">
            <div class="reloo-catalog-heading">
                <div>
                    <p class="reloo-eyebrow">TERBARU DI RELOO</p>
                    <h2 id="home-products-heading" class="h3 fw-bold mb-1">Pilihan item terbaru.</h2>
                    <p class="reloo-catalog-subtitle">Koleksi barang preloved yang baru saja diunggah oleh penjual.</p>
                </div>
                <a href="{{ route('catalog.index') }}" class="reloo-text-link">Lihat semua produk <span aria-hidden="true">→</span></a>
            </div>

            <nav class="reloo-filter-chips" aria-label="Filter cepat">
                <a class="reloo-filter-chip is-active" href="{{ route('catalog.index') }}">Semua</a>
                <a class="reloo-filter-chip" href="{{ route('catalog.index', ['condition' => 'baru_dengan_tag']) }}">Baru dengan Tag</a>
                <a class="reloo-filter-chip" href="{{ route('catalog.index', ['condition' => 'terawat_dengan_baik']) }}">Sangat Baik</a>
                <a class="reloo-filter-chip" href="{{ route('catalog.index', ['max_price' => 100000]) }}">Under 100rb</a>
                <a class="reloo-filter-chip" href="{{ route('catalog.index', ['q' => 'outerwear']) }}">Outerwear</a>
                <a class="reloo-filter-chip" href="{{ route('catalog.index', ['q' => 'sneakers']) }}">Sneakers</a>
            </nav>

            <div class="reloo-home-sort-row">
                <span>{{ $latestProducts->count() }} item terbaru</span>
                <form method="GET" action="{{ route('catalog.index') }}" class="reloo-sort-form">
                    <label for="home-sort">Urutkan:</label>
                    <select id="home-sort" name="sort" onchange="this.form.submit()">
                        <option value="latest">Terbaru</option>
                        <option value="cheapest">Harga Terendah</option>
                        <option value="expensive">Harga Tertinggi</option>
                    </select>
                </form>
            </div>

            @if ($latestProducts->isEmpty())
                <x-empty-state
                    icon="search"
                    title="Belum ada produk aktif"
                    description="Produk baru akan muncul di sini setelah penjual mulai berjualan."
                    action-label="Jelajahi Katalog"
                    :action-href="route('catalog.index')"
                />
            @else
                <div class="reloo-product-grid reloo-stagger-grid" data-reloo-product-grid>
                    @foreach ($latestProducts as $product)
                        @include('components.product-card', ['product' => $product])
                    @endforeach
                </div>
            @endif
        </section>
    </div>
</main>
@endsection
