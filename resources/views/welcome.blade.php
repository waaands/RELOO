@extends('layouts.app')

@section('title', 'reloo. — Thrift & Preloved Kampus PCR')

@push('styles')
    @vite('resources/css/reloo-marketplace.css')
@endpush

@section('content')
<main class="reference-marketplace" id="top">
    <div id="home">
        <div class="wrap hero">
            <div>
                <h1>Barang bekas kampus, <mark>masih bagus</mark>. Ketemu di gerbang.</h1>
                <p class="sub">Jaket, kalkulator, sepatu, buku semester lalu. Dijual mahasiswa PCR, diambil langsung di kampus.</p>
                <div class="cta">
                    <a class="btn" href="#etalase">Jelajahi Barang</a>
                    <a class="btn o" href="{{ route('my-products.create') }}">Jual Barang</a>
                    <a class="lk" href="{{ route('catalog.index') }}">Lihat Produk</a>
                </div>
                <div class="str">
                    <span><svg class="ic" aria-hidden="true"><use href="#pin"/></svg>COD area kampus</span>
                    <span><svg class="ic" aria-hidden="true"><use href="#chat"/></svg>Chat &amp; nego langsung</span>
                    <span><svg class="ic" aria-hidden="true"><use href="#shield"/></svg>Komunitas mahasiswa PCR</span>
                </div>
            </div>

            <div class="deck" id="deck" aria-label="Barang terbaru dari kampus">
                @forelse ($latestProducts->take(3) as $product)
                    @php
                        $heroImage = $product->images->firstWhere('is_primary', true) ?? $product->images->first();
                        $slug = \Illuminate\Support\Str::lower($product->category?->slug ?? '');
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
                    <a
                        class="dc {{ $loop->first ? 'f' : '' }}"
                        data-reference-deck-card="{{ $loop->index }}"
                        href="{{ route('products.show', $product) }}"
                        aria-label="{{ $product->title }}"
                    >
                        <div class="ph" style="--c: var(--priL)">
                            @if ($heroImage)
                                <img src="{{ $heroImage->url() }}" alt="" loading="lazy">
                            @else
                                <div class="tg"><x-category-vector :type="$iconType" /></div>
                            @endif
                            <span class="cn"><i></i>{{ $product->condition?->label() ?? 'Preloved' }}</span>
                        </div>
                        <div class="in">
                            <div>
                                <b>{{ $product->title }}</b>
                                <small>{{ $product->category?->name ?? 'Barang kampus' }} · {{ $product->seller?->name ?? 'Mahasiswa PCR' }}</small>
                            </div>
                            <span class="pt">Rp {{ number_format($product->price, 0, ',', '.') }}</span>
                        </div>
                    </a>
                @empty
                    <div class="reloo-reference-showcase-empty">
                        <x-category-vector type="untukmu" />
                        <strong>Barang pilihan kampus</strong>
                        <span>Produk terbaru akan tampil di sini.</span>
                    </div>
                @endforelse
            </div>
        </div>

        <section class="sec">
            <div class="wrap"><div class="sh"><h2>Jelajahi kategori</h2></div></div>
            <div class="wrap">
                <div class="cat" data-reloo-cat-carousel>
                    <button class="ar l" type="button" data-cat-prev aria-label="Geser kategori ke kiri"><svg class="ic"><use href="#arrow"/></svg></button>
                    <div class="cs" id="cs" data-cat-track aria-label="Kategori barang">
                        <a class="ct" href="{{ route('catalog.index') }}">
                            <x-category-vector type="untukmu" />
                            <span>Semua</span>
                        </a>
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
                            <a class="ct" href="{{ route('catalog.index', ['category' => $category->slug]) }}">
                                <x-category-vector :type="$iconType" />
                                <span>{{ $category->name }}</span>
                            </a>
                        @endforeach
                    </div>
                    <button class="ar r" type="button" data-cat-next aria-label="Geser kategori ke kanan"><svg class="ic"><use href="#arrow"/></svg></button>
                </div>
            </div>
        </section>

        <section class="sec" id="etalase">
            <div class="wrap">
                <div class="sh">
                    <h2>Baru diposting</h2>
                    <a class="btn o" href="{{ route('catalog.index') }}">Lihat Produk</a>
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
                    <div class="grid" id="grid" data-reloo-product-grid>
                        @foreach ($latestProducts as $product)
                            @include('components.product-card', ['product' => $product])
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        <section class="sec" id="titik">
            <div class="wrap">
                <div class="sh"><h2>Titik temu kampus PCR</h2></div>
                <div class="spot">
                    <div class="sl">
                        @forelse ($meetingPoints as $meetingPoint)
                            <div class="sr">
                                <em>{{ sprintf('%02d', $loop->iteration) }}</em>
                                <span>
                                    <b>{{ $meetingPoint->name }}</b>
                                    <small>{{ $meetingPoint->location_detail }}</small>
                                </span>
                            </div>
                        @empty
                            <p>Tentukan titik temu yang ramai dan nyaman melalui chat dengan penjual.</p>
                        @endforelse
                    </div>
                    <div class="sp2">
                        <h3>COD di area kampus</h3>
                        <p>Sepakati waktu dan titik temu lewat chat. Periksa kondisi barang sebelum menyelesaikan transaksi.</p>
                        <ul>
                            <li><svg class="ic"><use href="#shield"/></svg>Pilih titik yang ramai dan mudah dijangkau.</li>
                            <li><svg class="ic"><use href="#check"/></svg>Cek barang sebelum membayar.</li>
                        </ul>
                        <a class="btn" href="{{ route('catalog.index') }}">Cari barang untuk COD</a>
                    </div>
                </div>
            </div>
        </section>
    </div>
</main>
@endsection
