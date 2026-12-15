@php
    $cardImage = $product->images->firstWhere('is_primary', true) ?? $product->images->first();
    $sellerName = $product->seller?->name ?? 'Penjual RELOO';
    $sellerHandle = \Illuminate\Support\Str::of($sellerName)->lower()->replaceMatches('/[^a-z0-9]+/', '')->toString();
    $conditionLabel = $product->condition?->label() ?? 'Preloved';
    $isSold = (int) $product->stock < 1;
@endphp

<article class="product-card h-100">
    <div class="product-card-media">
        <a href="{{ route('products.show', $product) }}" class="product-card-image" aria-label="Lihat {{ $product->title }}">
            @if ($cardImage)
                <img src="{{ $cardImage->url() }}" alt="{{ $product->title }}" loading="lazy">
            @else
                <span class="product-placeholder">RELOO</span>
            @endif
        </a>
        @if ($isSold)
            <span class="product-card-sold">Terjual</span>
        @else
            <div class="product-card-quick-overlay" aria-hidden="true">
                <span class="product-card-condition-pill">{{ $conditionLabel }}</span>
            </div>
        @endif
        <button class="product-card-wishlist" type="button" disabled aria-label="Wishlist segera hadir" title="Wishlist segera hadir">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.8 8.7c0 5.1-8.8 10.2-8.8 10.2S3.2 13.8 3.2 8.7A4.7 4.7 0 0 1 12 6.2a4.7 4.7 0 0 1 8.8 2.5Z"/></svg>
        </button>
    </div>
    <div class="product-card-body">
        <p class="product-card-price">Rp {{ number_format($product->price, 0, ',', '.') }}</p>
        <a href="{{ route('products.show', $product) }}" class="product-card-title">{{ $product->title }}</a>
        <p class="product-card-meta">{{ $product->category?->name ?? 'Fashion' }} <span aria-hidden="true">·</span> {{ $conditionLabel }}</p>
        <div class="product-card-seller">
            @if ($product->seller)
                @if ($product->seller->avatar_path)
                    <img class="product-card-avatar" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($product->seller->avatar_path) }}" alt="" loading="lazy">
                @else
                    <span class="product-card-avatar product-card-avatar-fallback" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($sellerName, 0, 1)) }}</span>
                @endif
            @else
                <span class="product-card-avatar product-card-avatar-fallback" aria-hidden="true">R</span>
            @endif
            @if($product->seller && $product->seller->is_active)
                <a href="{{ route('sellers.show', $product->seller) }}" class="product-card-seller-link">@ {{ $sellerHandle ?: 'reloo' }}</a>
            @else
                <span>@ reloo</span>
            @endif
        </div>
    </div>
</article>
