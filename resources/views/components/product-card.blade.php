@php
    $cardImage = $product->images->firstWhere('is_primary', true) ?? $product->images->first();
    $galleryUrls = $product->images->map(fn ($img) => $img->url())->values()->all();
    $sellerName = $product->seller?->name ?? 'Penjual RELOO';
    $sellerHandle = \Illuminate\Support\Str::of($sellerName)->lower()->replaceMatches('/[^a-z0-9]+/', '')->toString();
    $conditionLabel = $product->condition?->label() ?? 'Preloved';
    $conditionValue = $product->condition?->value ?? '';
    $isLikeNew = in_array($conditionValue, ['baru_dengan_tag', 'terawat_dengan_baik'], true);
    $isSold = (int) $product->stock < 1;
    $categoryName = $product->category?->name ?? 'Fashion';
    $categorySlug = \Illuminate\Support\Str::slug($categoryName);
    $catLower = \Illuminate\Support\Str::lower($categoryName);
    $svgSymbol = match (true) {
        str_contains($catLower, 'buku') || str_contains($catLower, 'tulis') => 'book',
        str_contains($catLower, 'elektronik') => 'laptop',
        str_contains($catLower, 'sepatu') => 'shoe',
        str_contains($catLower, 'tas') => 'bagp',
        str_contains($catLower, 'wanita') => 'dress',
        str_contains($catLower, 'hobi') => 'racket',
        str_contains($catLower, 'rumah') => 'lamp',
        default => 'shirt',
    };
    $quickPayload = [
        'id' => $product->id,
        'title' => $product->title,
        'price' => (int) $product->price,
        'priceFormatted' => 'Rp ' . number_format($product->price, 0, ',', '.'),
        'condition' => $conditionLabel,
        'category' => $categoryName,
        'seller' => $sellerHandle ?: 'reloo',
        'sellerUrl' => $product->seller ? route('sellers.show', $product->seller) : null,
        'url' => route('products.show', $product),
        'isOwner' => auth()->id() !== null && (int) auth()->id() === (int) $product->user_id,
        'buyUrl' => auth()->id() !== null && (int) auth()->id() === (int) $product->user_id ? null : route('products.buy', $product),
        'chatUrl' => auth()->id() !== null && (int) auth()->id() === (int) $product->user_id ? null : route('conversations.start', $product),
        'images' => $galleryUrls,
        'svgSymbol' => $svgSymbol,
        'description' => \Illuminate\Support\Str::limit(strip_tags($product->description ?? 'Kondisi terawat, siap COD area kampus PCR.'), 180),
        'isGuest' => !auth()->check(),
        'loginUrl' => route('login'),
    ];
@endphp

<article
    class="item card"
    data-product-card
    data-product-id="{{ $product->id }}"
    data-title="{{ \Illuminate\Support\Str::lower($product->title . ' ' . $categoryName . ' ' . ($sellerHandle ?: 'reloo')) }}"
    data-price="{{ (int) $product->price }}"
    data-category="{{ $categorySlug }}"
    data-condition="{{ $isLikeNew ? 'like_new' : 'vintage' }}"
    data-created="{{ $product->created_at?->timestamp ?? 0 }}"
    data-product-json="{{ json_encode($quickPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}"
>
    <div class="pw">
        <div class="tile ph" style="--c: var(--priL)">
            @if ($isSold)
                <span class="bdg" style="background: var(--dng); color: #fff;">Terjual</span>
            @endif
            @if (auth()->id() !== null && (int) auth()->id() === (int) $product->user_id)
                <span class="bdg">Produk Anda</span>
            @endif

            <div class="tg"><svg viewBox="0 0 64 64" aria-hidden="true"><use href="#{{ $svgSymbol }}"/></svg></div>
            @if ($cardImage)
                <img src="{{ $cardImage->url() }}" alt="{{ $product->title }}" loading="lazy" onerror="this.remove()">
            @endif
            <span class="cn"><i></i>{{ $conditionLabel }}</span>
        </div>

        <button
            type="button"
            class="fh"
            data-wishlist-toggle
            data-product-id="{{ $product->id }}"
            aria-pressed="false"
            aria-label="Simpan {{ $product->title }}"
        >
            <svg class="ic" aria-hidden="true"><use href="#heart"/></svg>
        </button>
        <button type="button" class="qk" data-quickview-trigger aria-label="Intip {{ $product->title }}">Intip cepat</button>
    </div>

    <div class="bd">
        <div class="p price">Rp{{ number_format($product->price, 0, ',', '.') }}</div>
        <a href="{{ route('products.show', $product) }}" class="product-card-link">
            <span class="t">{{ $product->title }}</span>
        </a>
        <div class="m meta">{{ $conditionLabel }} · Kampus PCR</div>
    </div>
</article>
