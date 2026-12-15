@extends('layouts.app')

@section('title', $product->title.' — RELOO')

@section('content')
@php
    $primaryImage = $product->images->firstWhere('is_primary', true) ?? $product->images->first();
    $isOwner = auth()->check() && (int) auth()->id() === (int) $product->user_id;
    $wasRemovedByAdmin = $product->trashed() && $product->moderated_by !== null;
    $isPubliclyAvailable = ! $product->trashed() && $product->status->value === 'active';
    $canPurchase = auth()->check() && ! $isOwner && $product->canBePurchasedBy(auth()->user());
@endphp

<main class="container reloo-product-page reloo-product-detail-v3 py-4 py-lg-5">
    <nav aria-label="Breadcrumb" class="reloo-breadcrumb mb-3">
        <a href="{{ route('home') }}" class="hover-underline-slide">Beranda</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('catalog.index') }}" class="hover-underline-slide">Katalog</a>
        @if ($product->category)
            <span aria-hidden="true">/</span>
            <a href="{{ route('catalog.index', ['category' => $product->category->slug]) }}" class="hover-underline-slide">{{ $product->category->name }}</a>
        @endif
        <span aria-hidden="true">/</span>
        <span class="is-current text-truncate">{{ $product->title }}</span>
    </nav>

    @if ($product->trashed())
        <section class="product-visibility-panel reloo-product-availability is-removed" role="status">
            <span class="reloo-product-availability-icon"><x-reloo-icon name="info" size="20" /></span>
            <div>
                <strong>{{ $wasRemovedByAdmin ? 'Produk ini telah dihapus dari katalog publik oleh Admin.' : 'Produk ini sudah tidak tersedia di katalog publik.' }}</strong>
                <p>Stok tercatat {{ $product->stock }}. Status ini bukan berarti stok habis.</p>
                @if ($wasRemovedByAdmin && $product->moderation_note)
                    <div class="product-visibility-reason"><strong>Alasan Admin:</strong> {{ $product->moderation_note }}</div>
                @endif
            </div>
        </section>
    @elseif ($product->status->value === 'hidden')
        <section class="product-visibility-panel reloo-product-availability" role="status">
            <span class="reloo-product-availability-icon"><x-reloo-icon name="info" size="20" /></span>
            <div>
                <strong>Produk ini sedang disembunyikan dari katalog publik.</strong>
                <p>Produk tidak dapat dibeli sampai statusnya diaktifkan kembali.</p>
                @if ($product->moderation_note)
                    <div class="product-visibility-reason"><strong>Alasan Admin:</strong> {{ $product->moderation_note }}</div>
                @endif
            </div>
        </section>
    @elseif ($product->status->value === 'inactive')
        <section class="product-visibility-panel reloo-product-availability" role="status">
            <span class="reloo-product-availability-icon"><x-reloo-icon name="info" size="20" /></span>
            <div>
                <strong>Produk ini sedang berstatus nonaktif.</strong>
                <p>Produk tidak ditampilkan di katalog publik dan belum dapat dibeli.</p>
                @if ($product->moderation_note)
                    <div class="product-visibility-reason"><strong>Catatan:</strong> {{ $product->moderation_note }}</div>
                @endif
            </div>
        </section>
    @elseif ($product->stock < 1)
        <section class="product-visibility-panel reloo-product-availability is-sold-out" role="status">
            <span class="reloo-product-availability-icon"><x-reloo-icon name="package" size="20" /></span>
            <div>
                <strong>Stok produk ini sedang habis.</strong>
                <p>Produk masih dapat dilihat, tetapi tidak dapat dibeli sampai penjual memperbarui stok.</p>
            </div>
        </section>
    @endif

    <div class="reloo-product-layout reloo-product-detail-layout">
        <section class="reloo-product-gallery" aria-label="Galeri foto {{ $product->title }}">
            <div class="reloo-product-image-stage reloo-product-detail-stage">
                @if ($primaryImage)
                    <div class="reloo-product-image-trigger" role="button" tabindex="0" aria-label="Perbesar foto produk" aria-haspopup="dialog" data-action="open-lightbox">
                        <img id="main-product-image" class="reloo-product-main-image" src="{{ $primaryImage->url() }}" alt="{{ $product->title }}" fetchpriority="high" data-src="{{ $primaryImage->url() }}" data-alt="{{ $product->title }}">
                    </div>
                @else
                    <div class="reloo-product-image-placeholder">
                        <span class="brand-mark">R</span>
                        <span>Foto produk belum tersedia</span>
                    </div>
                @endif
                @if($product->stock < 1 && $isPubliclyAvailable)
                    <span class="reloo-product-image-badge">Stok habis</span>
                @endif
            </div>

            @if ($product->images->count() > 1)
                <div class="reloo-product-thumbnails" aria-label="Pilih foto produk">
                    @foreach ($product->images->take(5) as $image)
                        <button type="button" class="reloo-product-thumb js-product-thumb {{ $primaryImage && $image->id === $primaryImage->id ? 'is-active' : '' }}" data-src="{{ $image->url() }}" data-alt="{{ $product->title }} — Foto {{ $loop->iteration }}" aria-label="Tampilkan foto {{ $loop->iteration }}" aria-pressed="{{ $primaryImage && $image->id === $primaryImage->id ? 'true' : 'false' }}">
                            <img src="{{ $image->url() }}" alt="" loading="lazy">
                        </button>
                    @endforeach
                </div>
            @endif

            <section class="reloo-product-description reloo-product-description-panel">
                <h2>Deskripsi barang</h2>
                <p>{{ $product->description }}</p>
            </section>
        </section>

        <aside class="reloo-product-information reloo-product-detail-aside reloo-sticky-detail-panel" aria-labelledby="product-title">
            <div class="reloo-product-information-topline">
                <span class="reloo-product-tag"><x-reloo-icon name="tags" size="15" />{{ $product->category?->name ?? 'Kategori tidak tersedia' }}</span>
                @if ($isPubliclyAvailable && $product->stock > 0)
                    <span class="reloo-product-availability-inline">✓ Tersedia ({{ $product->stock }})</span>
                @endif
            </div>

            <h1 id="product-title" class="reloo-product-title">{{ $product->title }}</h1>
            <p class="reloo-product-price reloo-tabular" style="color: #2D6A4F;">Rp {{ number_format($product->price, 0, ',', '.') }}</p>

            <section class="reloo-product-spec-card" aria-label="Spesifikasi produk">
                <h2>Ringkasan Kondisi &amp; Detail</h2>
                <dl class="reloo-product-spec-grid">
                    <div><dt>Kondisi</dt><dd><span class="reloo-cond-pill">{{ $product->condition->label() }}</span></dd></div>
                    <div><dt>Kategori</dt><dd>{{ $product->category?->name ?? 'Tidak tersedia' }}</dd></div>
                    <div><dt>Lokasi COD</dt><dd>Kampus PCR</dd></div>
                    <div><dt>Stok</dt><dd class="reloo-tabular">{{ number_format($product->stock, 0, ',', '.') }} item</dd></div>
                </dl>
                @if (\Illuminate\Support\Str::contains(\Illuminate\Support\Str::lower($product->description ?? ''), ['minus', 'cacat', 'lecet', 'noda']))
                    <div class="reloo-minus-note-box mt-2">
                        <strong>Catatan Kondisi Jujur:</strong> Penjual mencantumkan detail minus pada deskripsi barang. Periksa foto &amp; deskripsi sebelum membeli.
                    </div>
                @endif
            </section>

            @auth
                @if ($isOwner)
                    <div class="reloo-product-owner-actions">
                        @unless ($product->trashed())
                            <a href="{{ route('my-products.edit', $product) }}" class="btn btn-primary"><x-reloo-icon name="package" size="18" />Edit Produk</a>
                            @if ($product->moderation_note && $product->status->value !== 'active')
                                <a href="{{ route('appeals.create', $product) }}" class="btn btn-outline-warning">Ajukan Banding</a>
                            @endif
                        @else
                            <div class="reloo-product-owner-note"><x-reloo-icon name="info" size="17" /><span>Produk yang sudah dihapus dari katalog publik tidak dapat diedit. Kamu dapat meminta peninjauan Admin melalui banding.</span></div>
                            @if ($wasRemovedByAdmin && $product->moderation_note)
                                <a href="{{ route('appeals.create', $product) }}" class="btn btn-outline-warning">Ajukan Banding</a>
                            @endif
                        @endunless
                    </div>
                @elseif ($canPurchase)
                    <div class="reloo-product-actions-stack">
                        <a href="{{ route('products.buy', $product) }}" class="btn btn-primary reloo-product-action-button"><x-reloo-icon name="shopping-bag" size="19" /><span>Beli Sekarang</span></a>
                        <div class="d-flex gap-2">
                            <form method="POST" action="{{ route('conversations.start', $product) }}" class="flex-grow-1">
                                @csrf
                                <button type="submit" class="btn btn-outline-primary w-100 reloo-product-action-button"><x-reloo-icon name="message-dots" size="18" /><span>Tawar Harga / Chat</span></button>
                            </form>
                            <button type="button" class="btn btn-outline-secondary reloo-detail-wishlist-btn" data-wishlist-toggle data-product-id="{{ $product->id }}" aria-label="Simpan ke wishlist" aria-pressed="false" title="Simpan ke Wishlist">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.8 8.7c0 5.1-8.8 10.2-8.8 10.2S3.2 13.8 3.2 8.7A4.7 4.7 0 0 1 12 6.2a4.7 4.7 0 0 1 8.8 2.5Z"/></svg>
                            </button>
                        </div>
                        <form method="POST" action="{{ route('cart.items.store', $product) }}" id="add-to-cart-form" class="reloo-product-cart-form">
                            @csrf
                            <button type="submit" class="btn btn-outline-secondary reloo-product-cart-button" id="add-to-cart-btn"><x-reloo-icon name="shopping-cart" size="17" /><span>Tambah ke Keranjang</span></button>
                        </form>
                    </div>
                    <div id="add-to-cart-feedback" class="reloo-product-cart-feedback d-none" role="status" aria-live="polite"></div>
                @elseif ($product->stock < 1 && $isPubliclyAvailable)
                    <div class="reloo-product-unavailable-note"><x-reloo-icon name="package" size="17" />Stok produk sedang habis.</div>
                @endif
                @error('product')<div class="alert alert-danger mt-3">{{ $message }}</div>@enderror
            @else
                @if ($isPubliclyAvailable && $product->stock > 0)
                    <div class="reloo-product-actions-stack">
                        <a href="{{ route('products.buy', $product) }}" class="btn btn-primary reloo-product-action-button"><x-reloo-icon name="shopping-bag" size="19" /><span>Beli Sekarang</span></a>
                        <a href="{{ route('login') }}" class="btn btn-outline-primary reloo-product-action-button"><x-reloo-icon name="message-dots" size="18" /><span>Masuk untuk Tawar / Nego</span></a>
                    </div>
                @else
                    <div class="reloo-product-unavailable-note"><x-reloo-icon name="package" size="17" />Produk belum tersedia untuk dibeli.</div>
                @endif
            @endauth

            <section class="reloo-product-seller reloo-product-seller-card" aria-label="Informasi penjual">
                @if($product->seller)
                    @include('components.user-avatar', ['user' => $product->seller, 'size' => 'md'])
                    <div class="reloo-product-seller-copy">
                        <span>Penjual</span>
                        @if($product->seller->is_active)
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <strong><a href="{{ route('sellers.show', $product->seller) }}" class="reloo-seller-profile-link">{{ $product->seller->name }}</a></strong>
                                <span class="reloo-hero-verified-badge">✓ Verified Seller</span>
                            </div>
                            <small>Penjual RELOO · <a href="{{ route('sellers.show', $product->seller) }}" class="reloo-seller-profile-link hover-underline-slide">Lihat etalase</a></small>
                        @else
                            <strong>{{ $product->seller->name }}</strong>
                            <small>Profil seller tidak tersedia</small>
                        @endif
                    </div>
                    <span class="reloo-product-seller-rating" title="Belum ada data rating"><x-reloo-icon name="star" size="15" />—</span>
                @else
                    <span class="reloo-chat-avatar-fallback"><x-reloo-icon name="user-round" size="22" /></span>
                    <div class="reloo-product-seller-copy"><span>Penjual</span><strong>Akun Tidak Ditemukan</strong><small>Informasi penjual tidak tersedia</small></div>
                @endif
            </section>

            @auth
                @if(! $isOwner)
                    <a href="{{ route('feedback.create', ['type' => 'product_report', 'product_id' => $product->id]) }}" class="reloo-product-report-link"><x-reloo-icon name="flag" size="16" />Laporkan Barang</a>
                @endif
            @endauth
        </aside>
    </div>

    @if (isset($similarProducts) && $similarProducts->isNotEmpty())
        <section class="mt-5 pt-4 border-top" aria-labelledby="similar-products-heading">
            <div class="reloo-section-title-row">
                <h2 id="similar-products-heading">Produk Serupa</h2>
                <a href="{{ route('catalog.index', $product->category ? ['category' => $product->category->slug] : []) }}" class="small fw-bold text-decoration-none hover-underline-slide" style="color: var(--reloo-green);">Lihat semua &rarr;</a>
            </div>
            <div class="reloo-product-grid">
                @foreach ($similarProducts as $similar)
                    @include('components.product-card', ['product' => $similar])
                @endforeach
            </div>
        </section>
    @endif
</main>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const mainImage = document.getElementById('main-product-image');
    const thumbs = document.querySelectorAll('.js-product-thumb');

    let currentSrc = mainImage?.dataset.src || mainImage?.src;
    let currentAlt = mainImage?.dataset.alt || mainImage?.alt;

    const lightbox = document.getElementById('relooLightbox');
    const lightboxImage = document.getElementById('relooLightboxImage');

    function openLightbox() {
        if (!lightbox || !lightboxImage || !currentSrc) return;
        lightboxImage.src = currentSrc;
        lightboxImage.alt = currentAlt || mainImage.alt;
        lightbox.classList.add('is-open');
        document.body.classList.add('reloo-lightbox-open');
    }

    function closeLightbox() {
        if (!lightbox) return;
        lightbox.classList.remove('is-open');
        document.body.classList.remove('reloo-lightbox-open');
    }

    if (mainImage) {
        mainImage.parentElement?.addEventListener('click', () => openLightbox());
        mainImage.parentElement?.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                openLightbox();
            }
        });
        thumbs.forEach((thumb) => {
            thumb.addEventListener('click', () => {
                currentSrc = thumb.dataset.src;
                currentAlt = thumb.dataset.alt;
                mainImage.src = currentSrc;
                mainImage.alt = currentAlt || mainImage.alt;
                mainImage.dataset.src = currentSrc;
                mainImage.dataset.alt = currentAlt;
                thumbs.forEach((item) => {
                    const active = item === thumb;
                    item.classList.toggle('is-active', active);
                    item.setAttribute('aria-pressed', active ? 'true' : 'false');
                });
            });
        });
    }

    if (lightbox) {
        lightbox.addEventListener('click', (event) => {
            const action = event.target.closest('[data-action]')?.dataset.action;
            if (action === 'close-lightbox') {
                closeLightbox();
            }
        });
        lightboxImage.addEventListener('click', (event) => {
            event.stopPropagation();
        });
    }

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && lightbox?.classList.contains('is-open')) {
            closeLightbox();
        }
    });

    const form = document.getElementById('add-to-cart-form');
    const btn = document.getElementById('add-to-cart-btn');
    const feedback = document.getElementById('add-to-cart-feedback');
    if (!form || !btn || !feedback) return;

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (btn.disabled) return;
        btn.disabled = true;

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: new FormData(form),
                credentials: 'same-origin',
            });
            const data = await response.json();

            if (response.ok) {
                feedback.className = 'reloo-product-cart-feedback is-success';
                feedback.textContent = data.message || 'Produk berhasil ditambahkan ke keranjang.';
                const cartLink = document.querySelector('a[href*="/cart"]');
                if (cartLink && typeof data.cart_count === 'number') {
                    let badge = cartLink.querySelector('.badge');
                    if (!badge) {
                        badge = document.createElement('span');
                        badge.className = 'badge rounded-pill text-bg-primary';
                        cartLink.append(badge);
                    }
                    badge.textContent = data.cart_count;
                }
                window.setTimeout(() => feedback.classList.add('d-none'), 3500);
            } else {
                const message = data?.errors?.product?.[0] || data?.message || 'Gagal menambahkan produk ke keranjang.';
                feedback.className = 'reloo-product-cart-feedback is-error';
                feedback.textContent = message;
            }
        } catch {
            form.submit();
        } finally {
            btn.disabled = false;
        }
    });
    });
    </script>

    <!-- Lightbox / modal gambar full size -->
    <div
        class="reloo-lightbox"
        id="relooLightbox"
        role="dialog"
        aria-modal="true"
        aria-label="Foto produk full size"
    >
        <div class="reloo-lightbox-backdrop" data-action="close-lightbox"></div>
        <div class="reloo-lightbox-content">
            <button
                type="button"
                class="reloo-lightbox-close"
                data-action="close-lightbox"
                aria-label="Tutup gambar"
            >
                <x-reloo-icon name="x" size="20" />
            </button>
            <img
                id="relooLightboxImage"
                src=""
                alt=""
                class="reloo-lightbox-image"
            >
        </div>
    </div>

@endsection
