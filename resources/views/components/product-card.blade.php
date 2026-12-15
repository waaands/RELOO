@php
    $cardImage = $product->images->firstWhere('is_primary', true) ?? $product->images->first();
    $secondImage = $product->images->first(fn ($img) => $cardImage && $img->id !== $cardImage->id);
    $galleryUrls = $product->images->map(fn ($img) => $img->url())->values()->all();
    $sellerName = $product->seller?->name ?? 'Penjual RELOO';
    $sellerHandle = \Illuminate\Support\Str::of($sellerName)->lower()->replaceMatches('/[^a-z0-9]+/', '')->toString();
    $conditionLabel = $product->condition?->label() ?? 'Preloved';
    $conditionValue = $product->condition?->value ?? '';
    $isLikeNew = in_array($conditionValue, ['baru_dengan_tag', 'terawat_dengan_baik'], true);
    $isSold = (int) $product->stock < 1;
    $postedAgo = $product->created_at ? $product->created_at->diffForHumans(short: true) : 'Baru masuk';
    $categoryName = $product->category?->name ?? 'Fashion';
    $categorySlug = \Illuminate\Support\Str::slug($categoryName);
    $quickPayload = [
        'id' => $product->id,
        'title' => $product->title,
        'price' => (int) $product->price,
        'priceFormatted' => 'Rp ' . number_format($product->price, 0, ',', '.'),
        'condition' => $conditionLabel,
        'isLikeNew' => $isLikeNew,
        'category' => $categoryName,
        'seller' => $sellerHandle ?: 'reloo',
        'sellerUrl' => ($product->seller && $product->seller->is_active) ? route('sellers.show', $product->seller) : route('catalog.index'),
        'url' => route('products.show', $product),
        'images' => $galleryUrls,
        'description' => \Illuminate\Support\Str::limit(strip_tags($product->description ?? 'Kondisi terawat, siap COD area kampus PCR atau kirim hari ini.'), 180),
        'postedAgo' => $postedAgo,
    ];
@endphp

<article
    class="product-card h-100"
    data-product-card
    data-product-id="{{ $product->id }}"
    data-title="{{ \Illuminate\Support\Str::lower($product->title . ' ' . $categoryName . ' ' . ($sellerHandle ?: 'reloo')) }}"
    data-price="{{ (int) $product->price }}"
    data-category="{{ $categorySlug }}"
    data-condition="{{ $isLikeNew ? 'like_new' : 'vintage' }}"
    data-created="{{ $product->created_at?->timestamp ?? 0 }}"
    data-product-json="{{ json_encode($quickPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}"
>
    {{-- Header Penjual --}}
    <div class="product-card-seller-top">
        @if ($product->seller && $product->seller->is_active)
            <a href="{{ route('sellers.show', $product->seller) }}" class="product-card-seller-info">
                @if ($product->seller->avatar_path)
                    <img class="product-card-avatar" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($product->seller->avatar_path) }}" alt="" loading="lazy">
                @else
                    <span class="product-card-avatar product-card-avatar-fallback" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($sellerName, 0, 1)) }}</span>
                @endif
                <span class="product-card-seller-name">{{ $sellerHandle ?: 'reloo' }}</span>
                <span class="product-card-verified" title="Penjual Terverifikasi" aria-label="Penjual Terverifikasi">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M12 2 14.8 4.2 18.3 3.9 19.2 7.3 22 9.4 20.6 12.6 21.3 16.1 18.1 17.6 16.6 20.8 13.1 20.1 9.9 21.5 7.8 18.7 4.4 17.8 4.1 14.3 1.9 11.5 4.2 8.9 4.5 5.4 7.9 4.5 10 1.7 12 2Zm-1.2 13.1 5.4-5.4-1.4-1.4-4 4-1.8-1.8-1.4 1.4 3.2 3.2Z"/>
                    </svg>
                </span>
            </a>
        @else
            <div class="product-card-seller-info">
                <span class="product-card-avatar product-card-avatar-fallback" aria-hidden="true">R</span>
                <span class="product-card-seller-name">reloo</span>
            </div>
        @endif
        <span class="product-card-time">{{ $postedAgo }}</span>
    </div>

    {{-- Thumbnail Foto (4:5 + Dual-Photo Crossfade) --}}
    <div class="product-card-media">
        <a href="{{ route('products.show', $product) }}" class="product-card-image" aria-label="Lihat {{ $product->title }}">
            @if ($cardImage)
                <img class="product-card-img-primary" src="{{ $cardImage->url() }}" alt="{{ $product->title }}" loading="lazy">
                @if ($secondImage)
                    <img class="product-card-img-secondary" src="{{ $secondImage->url() }}" alt="" loading="lazy">
                @endif
            @else
                <span class="product-placeholder">RELOO</span>
            @endif
        </a>

        @if ($isSold)
            <span class="product-card-sold-badge">Terjual</span>
        @endif

        <button
            class="product-card-wishlist-btn"
            type="button"
            data-wishlist-toggle
            data-product-id="{{ $product->id }}"
            aria-label="Simpan {{ $product->title }} ke wishlist"
            aria-pressed="false"
            title="Simpan ke Wishlist"
        >
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M20.8 8.7c0 5.1-8.8 10.2-8.8 10.2S3.2 13.8 3.2 8.7A4.7 4.7 0 0 1 12 6.2a4.7 4.7 0 0 1 8.8 2.5Z"/>
            </svg>
        </button>

        <span class="product-card-condition-badge {{ $isLikeNew ? 'product-card-condition-badge--like-new' : 'product-card-condition-badge--vintage' }}">
            {{ $conditionLabel }}
        </span>

        <button type="button" class="product-card-media-quickview d-none d-md-inline-flex" data-quickview-trigger data-product-id="{{ $product->id }}" aria-label="Intip cepat {{ $product->title }}">
            Intip
        </button>
    </div>

    {{-- Detail Produk --}}
    <div class="product-card-body">
        <a href="{{ route('products.show', $product) }}" class="product-card-link"><span class="product-card-title">{{ $product->title }}</span></a>
        <p class="product-card-price">Rp {{ number_format($product->price, 0, ',', '.') }}</p>
        <div class="product-card-footer-meta">
            <p class="product-card-meta">{{ $categoryName }}</p>
            <div class="product-card-actions-inline">
                <button type="button" class="product-card-quickview-btn" data-quickview-trigger data-product-id="{{ $product->id }}">Intip</button>
                <a href="{{ route('products.show', $product) }}" class="product-card-chat-cta">Tawar</a>
            </div>
        </div>
    </div>
</article>
