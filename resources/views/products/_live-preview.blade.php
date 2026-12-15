@php
    $previewPrimary = $product?->images?->firstWhere('is_primary', true) ?? $product?->images?->first();
    $previewSeller = auth()->user()?->name ?? 'Penjual RELOO';
@endphp

<aside class="reloo-form-preview-col" aria-label="Pratinjau kartu produk">
    <div class="reloo-form-preview-sticky">
        <div class="d-flex align-items-center justify-content-between mb-2">
            <span class="small fw-bold text-uppercase" style="letter-spacing: .04em; color: #2D6A4F;">Live Card Preview</span>
            <span class="small text-secondary">Tampilan di Katalog</span>
        </div>

        <article class="product-card" data-live-preview-card>
            <div class="product-card-seller-top">
                <div class="product-card-seller-info">
                    <span class="product-card-avatar product-card-avatar-fallback" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($previewSeller, 0, 1)) }}</span>
                    <span class="product-card-seller-name">{{ \Illuminate\Support\Str::lower(preg_replace('/[^a-zA-Z0-9]+/', '', $previewSeller)) ?: 'reloo' }}</span>
                    <span class="product-card-verified" title="Penjual Terverifikasi">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2 14.8 4.2 18.3 3.9 19.2 7.3 22 9.4 20.6 12.6 21.3 16.1 18.1 17.6 16.6 20.8 13.1 20.1 9.9 21.5 7.8 18.7 4.4 17.8 4.1 14.3 1.9 11.5 4.2 8.9 4.5 5.4 7.9 4.5 10 1.7 12 2Zm-1.2 13.1 5.4-5.4-1.4-1.4-4 4-1.8-1.8-1.4 1.4 3.2 3.2Z"/></svg>
                    </span>
                </div>
                <span class="product-card-time">Baru saja</span>
            </div>

            <div class="product-card-media">
                <div class="product-card-image">
                    <img class="product-card-img-primary {{ $previewPrimary ? '' : 'd-none' }}" src="{{ $previewPrimary ? $previewPrimary->url() : '' }}" alt="Pratinjau produk" data-preview-img>
                    <span class="product-placeholder {{ $previewPrimary ? 'd-none' : '' }}" data-preview-placeholder>RELOO</span>
                </div>
                <span class="product-card-condition-badge product-card-condition-badge--like-new" data-preview-condition>
                    {{ $product?->condition?->label() ?? 'Pilih kondisi' }}
                </span>
            </div>

            <div class="product-card-body">
                <span class="product-card-title" data-preview-title>{{ $product?->title ?? 'Nama barang preloved akan tampil di sini' }}</span>
                <p class="product-card-price reloo-tabular" data-preview-price>
                    Rp {{ number_format($product?->price ?? 0, 0, ',', '.') }}
                </p>
                <div class="product-card-footer-meta">
                    <p class="product-card-meta" data-preview-category>{{ $product?->category?->name ?? 'Kategori' }}</p>
                    <div class="product-card-actions-inline">
                        <span class="product-card-quickview-btn">Intip</span>
                        <span class="product-card-chat-cta">Tawar</span>
                    </div>
                </div>
            </div>
        </article>
    </div>
</aside>
