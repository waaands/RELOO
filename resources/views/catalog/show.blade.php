@extends('layouts.app')

@section('title', $product->title.' — RELOO')

@section('content')
@php
    $primaryImage = $product->images->firstWhere('is_primary', true) ?? $product->images->first();
    $galleryImages = $product->images->take(5)->values();
    $isOwner = auth()->check() && (int) auth()->id() === (int) $product->user_id;
    $wasRemovedByAdmin = $product->trashed() && $product->moderated_by !== null;
    $isPubliclyAvailable = ! $product->trashed() && $product->status->value === 'active';
    $canPurchase = auth()->check() && ! $isOwner && $product->canBePurchasedBy(auth()->user());
@endphp

<main class="container reloo-product-page py-4 py-lg-5">
    <a href="{{ route('catalog.index') }}" class="reloo-product-back-link">
        <x-reloo-icon name="arrow-left" size="18" />
        <span>Kembali ke katalog</span>
    </a>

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

    <div class="reloo-product-layout">
        <section class="reloo-product-gallery" aria-label="Galeri foto {{ $product->title }}" data-gallery='@json($galleryImages->map(fn ($image) => ["src" => $image->url(), "alt" => $product->title]))'>
            <div class="reloo-product-image-stage">
                @if ($primaryImage)
                    <div
                        class="reloo-product-image-trigger"
                        role="button"
                        tabindex="0"
                        aria-label="Perbesar foto produk"
                        aria-haspopup="dialog"
                        data-action="open-lightbox"
                    >
                        <img
                            id="main-product-image"
                            class="reloo-product-main-image"
                            src="{{ $primaryImage->url() }}"
                            alt="{{ $product->title }}"
                            fetchpriority="high"
                            data-src="{{ $primaryImage->url() }}"
                            data-alt="{{ $product->title }}"
                        >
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
                        <button
                            type="button"
                            class="reloo-product-thumb js-product-thumb {{ $primaryImage && $image->id === $primaryImage->id ? 'is-active' : '' }}"
                            data-src="{{ $image->url() }}"
                            data-alt="{{ $product->title }} — Foto {{ $loop->iteration }}"
                            aria-label="Tampilkan foto {{ $loop->iteration }}"
                            aria-pressed="{{ $primaryImage && $image->id === $primaryImage->id ? 'true' : 'false' }}"
                        >
                            <img src="{{ $image->url() }}" alt="" loading="lazy">
                        </button>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="reloo-product-information" aria-labelledby="product-title">
            <div class="reloo-product-information-topline">
                <div class="reloo-product-tags">
                    <span class="reloo-product-tag"><x-reloo-icon name="tags" size="15" />{{ $product->category?->name ?? 'Kategori tidak tersedia' }}</span>
                    <span class="reloo-product-tag"><x-reloo-icon name="badge-check" size="15" />{{ $product->condition->label() }}</span>
                </div>

                @auth
                    @if(! $isOwner)
                        <a
                            href="{{ route('feedback.create', ['type' => 'product_report', 'product_id' => $product->id]) }}"
                            class="reloo-product-report-button"
                            title="Laporkan Produk"
                            aria-label="Laporkan Produk"
                        >
                            <x-reloo-icon name="flag" size="18" />
                        </a>
                    @endif
                @endauth
            </div>

            <h1 id="product-title" class="reloo-product-title">{{ $product->title }}</h1>
            <p class="reloo-product-price">Rp{{ number_format($product->price, 0, ',', '.') }}</p>

            <div class="reloo-product-meta" aria-label="Informasi produk">
                <span class="reloo-product-meta-item">
                    <x-reloo-icon name="package" size="17" />
                    <span>Stok <strong>{{ number_format($product->stock, 0, ',', '.') }}</strong></span>
                </span>
                @if($product->seller)
                    <span class="reloo-product-meta-item">
                        <x-reloo-icon name="user-round" size="17" />
                        <span>Penjual <strong>{{ $product->seller->name }}</strong></span>
                    </span>
                @endif
            </div>

            <div class="reloo-product-description">
                <h2>Deskripsi</h2>
                <p>{{ $product->description }}</p>
            </div>

            @auth
                @if ($isOwner)
                    <div class="reloo-product-owner-actions">
                        @unless ($product->trashed())
                            <a href="{{ route('my-products.edit', $product) }}" class="btn btn-primary">
                                <x-reloo-icon name="package" size="18" />
                                Edit Produk
                            </a>
                            @if ($product->moderation_note && $product->status->value !== 'active')
                                <a href="{{ route('appeals.create', $product) }}" class="btn btn-outline-warning">Ajukan Banding</a>
                            @endif
                        @else
                            <div class="reloo-product-owner-note">
                                <x-reloo-icon name="info" size="17" />
                                <span>Produk yang sudah dihapus dari katalog publik tidak dapat diedit. Kamu dapat meminta peninjauan Admin melalui banding.</span>
                            </div>
                            @if ($wasRemovedByAdmin && $product->moderation_note)
                                <a href="{{ route('appeals.create', $product) }}" class="btn btn-outline-warning">Ajukan Banding</a>
                            @endif
                        @endunless
                    </div>
                @elseif ($canPurchase)
                    <div class="reloo-product-actions-primary">
                        <a href="{{ route('products.buy', $product) }}" class="btn btn-primary reloo-product-action-button">
                            <x-reloo-icon name="shopping-bag" size="19" />
                            <span>Beli Sekarang</span>
                        </a>
                        <form method="POST" action="{{ route('cart.items.store', $product) }}" id="add-to-cart-form">
                            @csrf
                            <button type="submit" class="btn btn-outline-primary reloo-product-action-button" id="add-to-cart-btn">
                                <x-reloo-icon name="shopping-cart" size="19" />
                                <span>Tambah ke Keranjang</span>
                            </button>
                        </form>
                    </div>
                    <div id="add-to-cart-feedback" class="reloo-product-cart-feedback d-none" role="status" aria-live="polite"></div>
                    <form method="POST" action="{{ route('conversations.start', $product) }}" class="reloo-product-chat-action">
                        @csrf
                        <button type="submit" class="btn btn-outline-secondary reloo-product-chat-button">
                            <x-reloo-icon name="message-dots" size="17" />
                            Chat Penjual
                        </button>
                    </form>
                @elseif ($product->stock < 1 && $isPubliclyAvailable)
                    <div class="reloo-product-unavailable-note"><x-reloo-icon name="package" size="17" />Stok produk sedang habis.</div>
                @endif

                @error('product')<div class="alert alert-danger mt-3">{{ $message }}</div>@enderror
            @else
                @if ($isPubliclyAvailable)
                    @if($product->stock > 0)
                        <div class="reloo-product-actions-primary">
                            <a href="{{ route('products.buy', $product) }}" class="btn btn-primary reloo-product-action-button">
                                <x-reloo-icon name="shopping-bag" size="19" />
                                <span>Beli Sekarang</span>
                            </a>
                            <a href="{{ route('login') }}" class="btn btn-outline-primary reloo-product-action-button">
                                <x-reloo-icon name="shopping-cart" size="19" />
                                <span>Masuk untuk Keranjang</span>
                            </a>
                        </div>
                    @else
                        <div class="reloo-product-unavailable-note"><x-reloo-icon name="package" size="17" />Stok produk sedang habis.</div>
                    @endif
                    <a href="{{ route('login') }}" class="btn btn-outline-secondary reloo-product-chat-button reloo-product-chat-guest">
                        <x-reloo-icon name="message-dots" size="17" />
                        Chat Penjual
                    </a>
                @endif
            @endauth

            <div class="reloo-product-seller">
                @if($product->seller)
                    @include('components.user-avatar', ['user' => $product->seller, 'size' => 'md'])
                    <div class="reloo-product-seller-copy">
                        <span>Penjual</span>
                        <strong>{{ $product->seller->name }}</strong>
                        <small>Mahasiswa Politeknik Caltex Riau</small>
                    </div>
                @else
                    <span class="reloo-chat-avatar-fallback"><x-reloo-icon name="user-round" size="22" /></span>
                    <div class="reloo-product-seller-copy">
                        <span>Penjual</span>
                        <strong>Akun Tidak Ditemukan</strong>
                        <small>Informasi penjual tidak tersedia</small>
                    </div>
                @endif
            </div>
        </section>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const mainImage = document.getElementById('main-product-image');
    const thumbs = document.querySelectorAll('.js-product-thumb');

    let currentSrc = mainImage?.dataset.src || mainImage?.src;
    let currentAlt = mainImage?.dataset.alt || mainImage?.alt;

    const lightbox = document.getElementById('relooLightbox');
    const lightboxImage = document.getElementById('relooLightboxImage');
    const lightboxCounter = document.getElementById('relooLightboxCounter');
    const gallery = document.querySelector('.reloo-product-gallery');
    const galleryItems = gallery ? JSON.parse(gallery.dataset.gallery || '[]') : [];
    let currentIndex = Math.max(0, galleryItems.findIndex((item) => item.src === currentSrc));

    function renderLightbox() {
        const item = galleryItems[currentIndex];
        if (!item || !lightboxImage) return;
        currentSrc = item.src;
        currentAlt = item.alt;
        lightboxImage.src = item.src;
        lightboxImage.alt = item.alt;
        if (lightboxCounter) lightboxCounter.textContent = `${currentIndex + 1} / ${galleryItems.length}`;
    }

    function openLightbox() {
        if (!lightbox || !lightboxImage || !currentSrc) return;
        renderLightbox();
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
                currentIndex = Math.max(0, galleryItems.findIndex((item) => item.src === currentSrc));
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
            if (action === 'previous-lightbox' || action === 'next-lightbox') {
                event.stopPropagation();
                currentIndex = action === 'next-lightbox'
                    ? (currentIndex + 1) % galleryItems.length
                    : (currentIndex - 1 + galleryItems.length) % galleryItems.length;
                renderLightbox();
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
        if (lightbox?.classList.contains('is-open') && galleryItems.length > 1 && (event.key === 'ArrowLeft' || event.key === 'ArrowRight')) {
            currentIndex = event.key === 'ArrowRight'
                ? (currentIndex + 1) % galleryItems.length
                : (currentIndex - 1 + galleryItems.length) % galleryItems.length;
            renderLightbox();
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
            <button type="button" class="reloo-lightbox-nav reloo-lightbox-prev" data-action="previous-lightbox" aria-label="Foto sebelumnya">‹</button>
            <button type="button" class="reloo-lightbox-nav reloo-lightbox-next" data-action="next-lightbox" aria-label="Foto berikutnya">›</button>
            <div id="relooLightboxCounter" class="reloo-lightbox-counter" aria-live="polite"></div>
        </div>
    </div>

@endsection
