@extends('layouts.app')

@section('title', 'RELOO — Marketplace Mahasiswa PCR')

@section('content')
<main>
    <section class="marketplace-hero">
        <div class="container py-5 py-lg-6">
            <div class="marketplace-hero-layout">
                <div class="marketplace-hero-copy">
                    <span class="small fw-bold text-primary text-uppercase">Marketplace mahasiswa PCR</span>
                    <h1 class="fw-bold lh-sm mt-2 mb-3">Jual dan temukan di kampus.</h1>
                    <p class="lead text-muted-reloo mb-4">Tempat sederhana untuk menemukan barang dari sesama mahasiswa Politeknik Caltex Riau. Sepakati waktu dan tempat melalui chat, lalu bayar tunai saat serah terima.</p>
                    <form method="GET" action="{{ route('catalog.index') }}" class="marketplace-search d-flex gap-2 p-2">
                        <label class="visually-hidden" for="home-search">Cari produk</label>
                        <input id="home-search" name="q" type="search" class="form-control border-0 shadow-none" placeholder="Cari buku, elektronik, fashion...">
                        <button class="btn btn-primary btn-search px-4" type="submit">Cari</button>
                    </form>
                    <div class="marketplace-hero-actions">
                        <a href="{{ route('my-products.create') }}" class="btn btn-primary">Jual Barang</a>
                        <a href="{{ route('catalog.index') }}" class="btn btn-outline-primary">Lihat Produk</a>
                    </div>
                </div>

                <aside class="marketplace-hero-aside" aria-label="Tentang RELOO">
                    <div class="marketplace-hero-note">
                        <span class="brand-mark" aria-hidden="true">R</span>
                        <p class="h4 fw-bold mt-4 mb-2">Lebih dekat, lebih praktis.</p>
                        <p class="text-muted-reloo mb-0">Jual beli antar mahasiswa dalam satu lingkungan kampus. Temukan barang yang kamu butuhkan atau beri kesempatan baru untuk barangmu.</p>
                        <div class="marketplace-promise-list mt-4">
                            <div><span class="marketplace-promise-dot" aria-hidden="true"></span><span>Komunitas mahasiswa PCR</span></div>
                            <div><span class="marketplace-promise-dot" aria-hidden="true"></span><span>Komunikasi langsung melalui chat</span></div>
                            <div><span class="marketplace-promise-dot" aria-hidden="true"></span><span>COD saat serah terima</span></div>
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </section>

    <div class="container py-5 py-lg-6">
        <section aria-labelledby="home-products-heading">
            <div class="section-heading-row mb-4">
                <div>
                    <span class="small text-primary text-uppercase fw-bold">Pilihan terbaru</span>
                    <h2 id="home-products-heading" class="h3 fw-bold mt-1 mb-1">Produk terbaru</h2>
                    <p class="text-muted-reloo mb-0">Maksimal delapan produk terbaru dari komunitas kampus.</p>
                </div>
            </div>
            @if($latestProducts->isEmpty())
                <x-empty-state
                    icon="package"
                    title="Belum ada produk aktif"
                    description="Produk baru akan muncul di sini setelah mahasiswa mulai berjualan."
                />
            @else
                <div class="row row-cols-2 row-cols-md-3 row-cols-xl-4 g-3 g-md-4 catalog-product-grid">
                    @foreach($latestProducts as $product)
                        <div class="col">@include('components.product-card', ['product' => $product])</div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
</main>
@endsection
