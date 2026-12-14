@extends('layouts.app')

@section('title', 'RELOO — Fashion Preloved Pilihan')

@section('content')
<main class="reloo-catalog-home">
    <div class="container reloo-catalog-container">
        <div class="reloo-trust-strip" role="note">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 19 6v5c0 4.5-2.8 8-7 10-4.2-2-7-5.5-7-10V6l7-3Z"/><path d="m9 12 2 2 4-4"/></svg>
            <span>Transaksi lebih tenang — komunikasikan detail dan sepakati metode pembayaran dengan penjual sebelum bertemu.</span>
        </div>

        <section class="reloo-home-catalog" aria-labelledby="home-products-heading">
            <div class="reloo-catalog-heading">
                <div>
                    <p class="reloo-eyebrow">PRELOVED, READY TO RELOVE</p>
                    <h1 id="home-products-heading">Temukan item berikutnya.</h1>
                    <p class="reloo-catalog-subtitle">Pilihan barang preloved dari komunitas RELOO.</p>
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
                <x-empty-state icon="search" title="Belum ada produk aktif" description="Produk baru akan muncul di sini setelah penjual mulai berjualan." />
            @else
                <div class="reloo-product-grid">
                    @foreach ($latestProducts as $product)
                        @include('components.product-card', ['product' => $product])
                    @endforeach
                </div>
            @endif
        </section>
    </div>
</main>
@endsection
