@php
    $activeCategory = $categories->firstWhere('slug', $filters['category'] ?? '');
    $conditionLabels = [
        'baru_dengan_tag' => 'Like New',
        'terawat_dengan_baik' => 'Sangat Baik',
        'sesuai_kondisi' => 'Vintage / Minus Tipis',
    ];
@endphp

<div class="toolbar">
    @if (collect($filters)->except('sort')->filter(fn ($value) => $value !== null && $value !== '' && $value !== false)->isNotEmpty())
        <div class="kchips">
            @foreach (['q', 'category', 'condition', 'min_price', 'max_price', 'verified_only'] as $filterName)
                @if (!empty($filters[$filterName]))
                    @php
                        $chipLabel = match ($filterName) {
                            'q' => 'Cari: '.$filters[$filterName],
                            'category' => 'Kategori: '.($activeCategory?->name ?? $filters[$filterName]),
                            'condition' => 'Kondisi: '.($conditionLabels[$filters[$filterName]] ?? $filters[$filterName]),
                            'min_price' => 'Min Rp '.number_format($filters[$filterName], 0, ',', '.'),
                            'max_price' => 'Maks Rp '.number_format($filters[$filterName], 0, ',', '.'),
                            default => 'Penjual aktif',
                        };
                    @endphp
                    <a class="kchip" href="{{ route('catalog.index', request()->except([$filterName, 'page'])) }}">{{ $chipLabel }} <span aria-hidden="true">&times;</span></a>
                @endif
            @endforeach
        </div>
    @else
        <span>{{ $products->total() }} barang ditemukan</span>
    @endif

    <form method="GET" action="{{ route('catalog.index') }}" class="r" data-catalog-ajax>
        @foreach (['q', 'category', 'condition', 'min_price', 'max_price', 'verified_only'] as $filterName)
            @if (!empty($filters[$filterName]))
                <input type="hidden" name="{{ $filterName }}" value="{{ $filters[$filterName] }}">
            @endif
        @endforeach
        <label for="catalog-sort">Urutkan</label>
        <select id="catalog-sort" name="sort">
            <option value="latest" @selected($filters['sort'] === 'latest')>Terbaru</option>
            <option value="cheapest" @selected($filters['sort'] === 'cheapest')>Harga terendah</option>
            <option value="expensive" @selected($filters['sort'] === 'expensive')>Harga tertinggi</option>
        </select>
    </form>
</div>

@if ($errors->any())
    <div class="alert alert-danger" role="alert">Periksa kembali filter yang dipilih.</div>
@endif

@if ($products->isEmpty())
    <div class="empty">
        <b>Belum ada barang yang cocok.</b><br>
        Longgarkan filter atau pilih kata kunci lain.
        <p><a class="pill" href="{{ route('catalog.index') }}">Reset filter</a></p>
    </div>
@else
    <p class="meta">Menampilkan {{ $products->firstItem() }}–{{ $products->lastItem() }} dari {{ $products->total() }} barang</p>
    <div class="grid kg row-cols-lg-4" data-reloo-product-grid data-reloo-catalog-grid>
        @foreach ($products as $product)
            @include('components.product-card', ['product' => $product])
        @endforeach
    </div>
    <div class="pagination">{{ $products->links('pagination::bootstrap-5') }}</div>
@endif
