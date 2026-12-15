@extends('layouts.app')

@section('title', 'RELOO — Marketplace Preloved Kampus')

@section('content')
<main>
    <div class="container reloo-landing-container">

        {{-- 1. COMPACT EDITORIAL BANNER WITH 5s AUTO-PROGRESS --}}
        <section aria-label="Sorotan kurasi RELOO">
            <div class="reloo-hero-carousel" data-reloo-hero-carousel>
                <div class="reloo-hero-track" data-reloo-hero-track>
                    <div class="reloo-hero-slide">
                        <div>
                            <span class="reloo-hero-pill">Baru masuk · Kurasi Kampus PCR</span>
                            <h1 class="reloo-hero-title">
                                Fashion preloved terkurasi, siap <span>nego tipis</span> di kampus.
                            </h1>
                            <p class="reloo-hero-desc">
                                Kondisi 9.5/10, foto asli tanpa filter berlebih, dan transaksi COD langsung di area Politeknik Caltex Riau.
                            </p>
                            <div class="d-flex flex-wrap gap-2">
                                <a href="#rekomendasi-produk" class="btn btn-primary px-4">Lihat Etalase</a>
                                <a href="{{ route('catalog.index', ['condition' => 'baru_dengan_tag']) }}" class="btn btn-outline-primary px-4">Kurasi Like New</a>
                            </div>
                        </div>
                        <div class="reloo-hero-visual" aria-hidden="true">
                            <div class="reloo-hero-preview-stack">
                                <div class="reloo-hero-editorial-card reloo-hero-editorial-card--back-2" data-hero-depth="0.55">
                                    <div class="d-flex align-items-center justify-content-between gap-2">
                                        <span class="reloo-hero-verified-badge">✓ Verified Seller</span>
                                        <span class="reloo-hero-price-tag">Rp 95.000</span>
                                    </div>
                                    <div class="small fw-semibold text-dark mt-1">Kemeja Flanel Uniqlo</div>
                                </div>
                                <div class="reloo-hero-editorial-card reloo-hero-editorial-card--back" data-hero-depth="1.0">
                                    <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                        <span class="reloo-hero-verified-badge">✓ Verified Seller</span>
                                        <span class="reloo-hero-price-tag">Rp 115.000</span>
                                    </div>
                                    <div class="small fw-semibold text-dark">Varsity Jacket Vintage</div>
                                </div>
                                <div class="reloo-hero-editorial-card reloo-hero-editorial-card--front" data-hero-depth="1.5">
                                    <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                        <span class="reloo-hero-verified-badge">✓ Verified Seller</span>
                                        <span class="reloo-hero-price-tag">Rp 145.000</span>
                                    </div>
                                    <div class="d-flex align-items-center gap-3">
                                        <x-category-vector type="pria" />
                                        <div class="min-w-0">
                                            <div class="fw-bold text-dark">Outerwear &amp; Streetwear</div>
                                            <div class="small text-secondary">Kondisi 9.5/10 • COD Kampus PCR hari ini</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="reloo-hero-slide">
                        <div>
                            <span class="reloo-hero-pill">Under 150K Steals</span>
                            <h2 class="reloo-hero-title">
                                Temuan <span>di bawah 150 ribu</span> yang masih mulus.
                            </h2>
                            <p class="reloo-hero-desc">
                                Kemeja, sneakers, hingga tas kuliah terawat dari sesama mahasiswa dengan harga ramah kantong.
                            </p>
                            <div class="d-flex flex-wrap gap-2">
                                <a href="{{ route('catalog.index', ['max_price' => 150000]) }}" class="btn btn-primary px-4">Filter Under 150K</a>
                                <a href="{{ route('catalog.index', ['sort' => 'cheapest']) }}" class="btn btn-outline-primary px-4">Urutkan Termurah</a>
                            </div>
                        </div>
                        <div class="reloo-hero-visual" aria-hidden="true">
                            <div class="reloo-hero-preview-stack">
                                <div class="reloo-hero-editorial-card reloo-hero-editorial-card--back-2" data-hero-depth="0.55">
                                    <div class="d-flex align-items-center justify-content-between gap-2">
                                        <span class="badge rounded-pill text-bg-warning">Hemat</span>
                                        <span class="reloo-hero-price-tag">Rp 65.000</span>
                                    </div>
                                    <div class="small fw-semibold text-dark mt-1">Hoodie Kampus Terawat</div>
                                </div>
                                <div class="reloo-hero-editorial-card reloo-hero-editorial-card--back" data-hero-depth="1.0">
                                    <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                        <span class="badge rounded-pill text-bg-warning">Best Value</span>
                                        <span class="reloo-hero-price-tag">Rp 85.000</span>
                                    </div>
                                    <div class="small fw-semibold text-dark">Tote Bag Kanvas Kuliah</div>
                                </div>
                                <div class="reloo-hero-editorial-card reloo-hero-editorial-card--front" data-hero-depth="1.5">
                                    <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                        <span class="reloo-hero-verified-badge">✓ Verified Seller</span>
                                        <span class="reloo-hero-price-tag">Rp 120.000</span>
                                    </div>
                                    <div class="d-flex align-items-center gap-3">
                                        <x-category-vector type="sepatu" />
                                        <div class="min-w-0">
                                            <div class="fw-bold text-dark">Sneakers &amp; Tas Kuliah</div>
                                            <div class="small text-secondary">Bisa nego tipis &amp; cek fisik langsung saat COD</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="reloo-hero-slide">
                        <div>
                            <span class="reloo-hero-pill">Jual Cepat Tanpa Ribet</span>
                            <h2 class="reloo-hero-title">
                                Lemari penuh? Jual barangmu <span>hari ini</span>.
                            </h2>
                            <p class="reloo-hero-desc">
                                Pasang foto produk, tulis detail minus secara jujur, dan terima tawaran langsung lewat chat.
                            </p>
                            <div class="d-flex flex-wrap gap-2">
                                @if (!auth()->check() || auth()->user()->role === \App\Enums\UserRole::User)
                                    <a href="{{ route('my-products.create') }}" class="btn btn-primary px-4">Jual Barang</a>
                                @endif
                                <a href="{{ route('catalog.index') }}" class="btn btn-outline-primary px-4 hover-underline-slide">Lihat Produk</a>
                            </div>
                        </div>
                        <div class="reloo-hero-visual" aria-hidden="true">
                            <div class="reloo-hero-preview-stack">
                                <div class="reloo-hero-editorial-card reloo-hero-editorial-card--back-2" data-hero-depth="0.55">
                                    <div class="d-flex align-items-center justify-content-between gap-2">
                                        <span class="reloo-hero-verified-badge">✓ Verified Seller</span>
                                        <span class="reloo-hero-price-tag">COD PCR</span>
                                    </div>
                                    <div class="small fw-semibold text-dark mt-1">Chat Nego Real-Time</div>
                                </div>
                                <div class="reloo-hero-editorial-card reloo-hero-editorial-card--back" data-hero-depth="1.0">
                                    <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                        <span class="reloo-hero-verified-badge">✓ Verified Seller</span>
                                        <span class="reloo-hero-price-tag">0% Fee</span>
                                    </div>
                                    <div class="small fw-semibold text-dark">Pasang Iklan dalam 1 Menit</div>
                                </div>
                                <div class="reloo-hero-editorial-card reloo-hero-editorial-card--front" data-hero-depth="1.5">
                                    <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                        <span class="reloo-hero-verified-badge">✓ Verified Seller</span>
                                        <span class="reloo-hero-price-tag">Gratis Listing</span>
                                    </div>
                                    <div class="d-flex align-items-center gap-3">
                                        <x-category-vector type="tas" />
                                        <div class="min-w-0">
                                            <div class="fw-bold text-dark">Upload &amp; Nego Langsung</div>
                                            <div class="small text-secondary">Aman sesama komunitas kampus</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <button type="button" class="reloo-hero-ctrl reloo-hero-ctrl--prev" data-hero-prev aria-label="Slide sebelumnya">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                </button>
                <button type="button" class="reloo-hero-ctrl reloo-hero-ctrl--next" data-hero-next aria-label="Slide berikutnya">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                </button>

                <div class="reloo-hero-dots" role="tablist" aria-label="Pilih slide banner">
                    <button type="button" class="reloo-hero-dot is-active" data-hero-dot="0" aria-label="Slide 1"></button>
                    <button type="button" class="reloo-hero-dot" data-hero-dot="1" aria-label="Slide 2"></button>
                    <button type="button" class="reloo-hero-dot" data-hero-dot="2" aria-label="Slide 3"></button>
                </div>

                <div class="reloo-hero-progress" aria-hidden="true">
                    <div class="reloo-hero-progress__bar" data-hero-progress></div>
                </div>
            </div>
        </section>

        {{-- 2. JELAJAHI RELOO — MULTI-COLOR FLAT VECTOR + DRAG-TO-SCROLL --}}
        @php
            $exploreCategories = [
                ['label' => 'Semua', 'key' => 'all', 'type' => 'untukmu'],
                ['label' => 'Fesyen Pria', 'key' => 'pria', 'type' => 'pria'],
                ['label' => 'Fesyen Wanita', 'key' => 'wanita', 'type' => 'wanita'],
                ['label' => 'Sepatu', 'key' => 'sepatu', 'type' => 'sepatu'],
                ['label' => 'Tas & Aksesori', 'key' => 'tas', 'type' => 'tas'],
                ['label' => 'Elektronik', 'key' => 'elektronik', 'type' => 'elektronik'],
                ['label' => 'Hobi & Koleksi', 'key' => 'hobi', 'type' => 'hobi'],
                ['label' => 'Buku & Tulis', 'key' => 'buku', 'type' => 'buku'],
                ['label' => 'Rumah Tangga', 'key' => 'rumah', 'type' => 'rumah'],
                ['label' => 'Branded', 'key' => 'branded', 'type' => 'branded'],
            ];
            $knownCatKeys = collect($exploreCategories)->pluck('key')->reject(fn ($k) => $k === 'all')->all();
            foreach ($categories ?? [] as $dbCategory) {
                $slug = (string) $dbCategory->slug;
                $alreadyCovered = collect($knownCatKeys)->contains(fn ($k) => str_contains($slug, $k));
                if (!$alreadyCovered) {
                    $exploreCategories[] = [
                        'label' => $dbCategory->name,
                        'key' => $slug,
                        'type' => 'untukmu',
                    ];
                }
            }
        @endphp

        <section aria-labelledby="explore-categories-heading" class="reloo-explore-section">
            <div class="reloo-section-title-row">
                <h2 id="explore-categories-heading">Jelajahi kategori</h2>
                <a href="{{ route('catalog.index') }}" class="small fw-bold text-decoration-none hover-underline-slide" style="color: var(--reloo-green);">Semua kategori &rarr;</a>
            </div>

            <div class="reloo-cat-carousel-wrap" data-reloo-cat-carousel>
                <button type="button" class="reloo-cat-arrow reloo-cat-arrow--prev" data-cat-prev aria-label="Geser kategori ke kiri">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                </button>

                <div class="reloo-cat-track" data-cat-track>
                    @foreach ($exploreCategories as $cat)
                        <button
                            type="button"
                            class="reloo-cat-item {{ $cat['key'] === 'all' ? 'is-active' : '' }}"
                            data-cat-filter="{{ $cat['key'] }}"
                        >
                            <span class="reloo-cat-icon-box">
                                <x-category-vector :type="$cat['type']" />
                            </span>
                            <span class="reloo-cat-label">{{ $cat['label'] }}</span>
                        </button>
                    @endforeach
                </div>

                <button type="button" class="reloo-cat-arrow reloo-cat-arrow--next" data-cat-next aria-label="Geser kategori ke kanan">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                </button>
            </div>
        </section>

        {{-- 2B. EDITORIAL BENTO STRIP (3 KURASI TEMATIK INTERAKTIF) --}}
        <section class="reloo-bento-strip" aria-label="Sorotan kurasi cepat" data-reloo-reveal>
            <button type="button" class="reloo-bento-card reloo-bento-card--surface" data-bento-filter="latest">
                <div>
                    <span class="reloo-bento-eyebrow">Update Kampus</span>
                    <h3 class="reloo-bento-title">Baru Masuk Hari Ini</h3>
                    <p class="reloo-bento-desc">Temuan preloved terbaru yang baru saja diunggah mahasiswa PCR.</p>
                </div>
                <span class="reloo-bento-cta hover-underline-slide">Tampilkan terbaru &rarr;</span>
            </button>

            <button type="button" class="reloo-bento-card reloo-bento-card--pale" data-bento-filter="under_150k">
                <div>
                    <span class="reloo-bento-eyebrow">Ramah Kantong</span>
                    <h3 class="reloo-bento-title">Kurasi Under 150K</h3>
                    <p class="reloo-bento-desc">Barang terawat di bawah Rp 150.000, siap nego tipis saat COD.</p>
                </div>
                <span class="reloo-bento-cta hover-underline-slide">Filter Under 150K &rarr;</span>
            </button>

            <button type="button" class="reloo-bento-card reloo-bento-card--surface" data-bento-filter="like_new">
                <div>
                    <span class="reloo-bento-eyebrow">✓ Terkurasi</span>
                    <h3 class="reloo-bento-title">Pilihan Terverifikasi</h3>
                    <p class="reloo-bento-desc">Kondisi mulus &amp; like new dari penjual terverifikasi komunitas.</p>
                </div>
                <span class="reloo-bento-cta hover-underline-slide">Lihat Like New &rarr;</span>
            </button>
        </section>

        {{-- 3. REKOMENDASI UNTUKMU — REAL-TIME MULTI-FILTER & AUTO-SORTING --}}
        <section id="rekomendasi-produk" aria-labelledby="recommendations-heading" data-reloo-reveal>
            <div class="reloo-section-title-row">
                <h2 id="recommendations-heading">Rekomendasi Untukmu</h2>
                <span class="small text-secondary reloo-tabular" data-reloo-result-count>{{ $latestProducts->count() }} barang aktif</span>
            </div>

            <div class="reloo-filter-bar">
                <div class="reloo-filter-chips" role="group" aria-label="Filter kondisi dan harga">
                    <button type="button" class="reloo-filter-chip is-active" data-pill-filter="all">Semua</button>
                    <button type="button" class="reloo-filter-chip" data-pill-filter="like_new">Like New</button>
                    <button type="button" class="reloo-filter-chip" data-pill-filter="vintage">Vintage</button>
                    <button type="button" class="reloo-filter-chip" data-pill-filter="under_150k">Under 150K</button>
                    <button type="button" class="reloo-filter-chip" data-pill-filter="nego">Bisa Nego</button>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <label for="reloo-live-sort" class="small text-secondary mb-0">Urutkan:</label>
                    <select id="reloo-live-sort" class="form-select form-select-sm w-auto" data-reloo-live-sort>
                        <option value="latest">Terbaru</option>
                        <option value="cheapest">Harga Terendah</option>
                        <option value="expensive">Harga Tertinggi</option>
                    </select>
                </div>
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
                <div class="reloo-product-grid" data-reloo-product-grid data-reloo-live-grid>
                    @foreach ($latestProducts as $product)
                        @include('components.product-card', ['product' => $product])
                    @endforeach
                </div>

                <div class="reloo-empty-state mt-3" hidden data-reloo-filter-empty>
                    <h3 class="reloo-empty-state__title">Tidak ada barang yang cocok</h3>
                    <p class="reloo-empty-state__description">Coba ubah kategori atau filter kondisi untuk melihat barang lainnya.</p>
                    <button type="button" class="btn btn-primary btn-sm px-3" data-reloo-filter-reset>Reset Filter</button>
                </div>
            @endif
        </section>

        {{-- 4. KURASI PILIHAN EDITOR --}}
        <section class="mt-4 pt-2" aria-labelledby="editor-curation-heading">
            <div class="reloo-section-title-row">
                <h2 id="editor-curation-heading">Kurasi Pilihan Editor</h2>
            </div>

            <div class="reloo-curation-grid">
                <a href="{{ route('catalog.index', ['q' => 'outerwear']) }}" class="reloo-curation-card">
                    <div>
                        <span class="reloo-curation-badge">Baru masuk</span>
                        <h3>Vintage Streetwear</h3>
                        <p>Jaket denim, varsity, dan hoodie pilihan yang siap pakai.</p>
                    </div>
                    <span class="reloo-curation-cta">Lihat koleksi &rarr;</span>
                </a>

                <a href="{{ route('catalog.index', ['max_price' => 150000]) }}" class="reloo-curation-card">
                    <div>
                        <span class="reloo-curation-badge">Nego tipis</span>
                        <h3>Under 150K Steals</h3>
                        <p>Item terawat dengan harga mahasiswa di bawah Rp 150.000.</p>
                    </div>
                    <span class="reloo-curation-cta">Berburu hemat &rarr;</span>
                </a>

                <a href="{{ route('catalog.index', ['condition' => 'baru_dengan_tag']) }}" class="reloo-curation-card">
                    <div>
                        <span class="reloo-curation-badge">Kondisi 9.5/10</span>
                        <h3>Branded Terkurasi</h3>
                        <p>Barang merek populer kondisi mulus atau baru dengan tag.</p>
                    </div>
                    <span class="reloo-curation-cta">Lihat branded &rarr;</span>
                </a>
            </div>
        </section>

        {{-- 5. TERAKHIR DILIHAT (AUTO-PERSISTED IN LOCALSTORAGE) --}}
        <section class="reloo-recent-strip" hidden data-reloo-recent-strip aria-labelledby="recent-viewed-heading">
            <div class="reloo-section-title-row">
                <h2 id="recent-viewed-heading">Terakhir Dilihat</h2>
                <button type="button" class="btn btn-link btn-sm p-0 text-secondary text-decoration-none" data-reloo-recent-clear>Hapus riwayat</button>
            </div>
            <div class="reloo-recent-track" data-reloo-recent-track></div>
        </section>

    </div>
</main>
@endsection
