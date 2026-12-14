{{-- Compact product context for this room. Rendered only when the pair has actually discussed a product. --}}
@if(! empty($productContexts))
    <section class="reloo-chat-product-context" aria-label="Produk yang dibahas dalam percakapan">
        @if(count($productContexts) > 1)
            <div class="reloo-chat-product-context-selector">
                <span class="reloo-chat-product-context-label" id="chat-product-context-label">Produk yang dibahas</span>
                <div class="reloo-chat-product-context-chips" role="group" aria-labelledby="chat-product-context-label">
                    @foreach($productContexts as $context)
                        <button
                            type="button"
                            class="reloo-chat-product-context-chip"
                            data-context-key="{{ $context['key'] }}"
                            aria-pressed="{{ $selectedProductContextKey === $context['key'] ? 'true' : 'false' }}"
                            title="{{ $context['name'] }}"
                        ><span>{{ $context['name'] }}</span></button>
                    @endforeach
                </div>
            </div>
        @endif

        @foreach($productContexts as $context)
            @php($contextProduct = $context['product'])
            <div
                class="reloo-chat-product-context-panel"
                data-context-panel="{{ $context['key'] }}"
                @if($selectedProductContextKey !== $context['key']) hidden @endif
            >
                @if($context['image'])
                    <img
                        src="{{ $context['image']->url() }}"
                        alt=""
                        class="reloo-chat-product-context-thumb"
                        loading="lazy"
                    >
                @else
                    <span class="reloo-chat-product-context-thumb reloo-chat-product-context-placeholder" aria-hidden="true"><x-reloo-icon name="package" size="20" /></span>
                @endif

                <div class="reloo-chat-product-context-copy">
                    <span class="reloo-chat-product-context-name" title="{{ $context['name'] }}">{{ $context['name'] }}</span>
                    <span class="reloo-chat-product-context-meta">
                        @if($context['price'] !== null)
                            <span class="reloo-chat-product-context-price">Rp{{ number_format($context['price'], 0, ',', '.') }}</span>
                        @endif
                        @unless($context['is_available'])
                            <span class="reloo-chat-product-context-badge">Tidak tersedia</span>
                        @endunless
                    </span>
                </div>

                @if($contextProduct && $context['is_available'])
                    <div class="reloo-chat-product-context-actions">
                        <button type="button" class="reloo-chat-negotiate-button" data-negotiate-product="{{ $context['name'] }}" data-negotiate-price="{{ $context['price'] ?? 0 }}">Ajukan Nego</button>
                        @if(auth()->check() && $contextProduct->canBePurchasedBy(auth()->user()))
                            <a href="{{ route('products.buy', $contextProduct) }}" class="reloo-chat-buy-link">Beli</a>
                        @endif
                        <a href="{{ route('products.show', $contextProduct) }}" class="reloo-chat-product-context-link" aria-label="Lihat detail {{ $context['name'] }}"><span>Lihat produk</span><x-reloo-icon name="external-link" size="15" /></a>
                    </div>
                @endif
            </div>
        @endforeach
    </section>
@endif
