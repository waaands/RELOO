@extends('layouts.app')
@section('title', 'Produk Saya — RELOO')
@section('content')
<main class="container reloo-seller-page">
    <header class="reloo-seller-header"><div><span>RUANG KERJA PENJUAL</span><h1>Kelola etalase</h1><p>Atur produk, pantau penjualan, dan perbarui informasi barang Anda.</p></div><a href="{{ route('my-products.create') }}" class="btn reloo-btn-primary">＋ Pasang Produk</a></header>

    <section class="reloo-seller-stats" aria-label="Ringkasan penjualan">
        <article class="reloo-stat-card"><span>Total listing</span><strong>{{ number_format($sellerStats['listings'], 0, ',', '.') }}</strong><small>Produk aktif di etalase</small></article>
        <article class="reloo-stat-card"><span>Terjual</span><strong>{{ number_format($sellerStats['sold'], 0, ',', '.') }}</strong><small>Unit dari transaksi selesai</small></article>
        <article class="reloo-stat-card"><span>Total pendapatan</span><strong class="reloo-stat-money">Rp{{ number_format($sellerStats['revenue'], 0, ',', '.') }}</strong><small>Dari transaksi selesai</small></article>
    </section>

    <div class="reloo-listing-heading"><div><h2>Daftar produk</h2><p>{{ $products->total() }} produk tercatat</p></div></div>
    @if ($products->isEmpty())
        <section class="reloo-empty-listing"><div class="reloo-empty-mark">＋</div><h2>Etalase masih kosong</h2><p>Mulai dengan memasang barang preloved pertama Anda.</p><a href="{{ route('my-products.create') }}" class="btn reloo-btn-primary">Pasang Produk</a></section>
    @else
        <div class="reloo-seller-table-wrap">
            <table class="reloo-seller-table">
                <thead><tr><th scope="col">Produk</th><th scope="col">Harga</th><th scope="col">Stok</th><th scope="col">Status</th><th scope="col" class="text-end">Aksi</th></tr></thead>
                <tbody>
                @foreach ($products as $product)
                    @php
                        $cover = $product->images->firstWhere('is_primary', true) ?? $product->images->first();
                        if ($product->trashed()) { $statusKey = 'deleted'; $statusLabel = 'Dihapus'; }
                        elseif ($product->status->value === 'active' && $product->stock < 1) { $statusKey = 'sold'; $statusLabel = 'Terjual'; }
                        elseif ($product->status->value === 'inactive') { $statusKey = 'pending'; $statusLabel = 'Pending'; }
                        elseif ($product->status->value === 'hidden') { $statusKey = 'hidden'; $statusLabel = 'Disembunyikan'; }
                        else { $statusKey = 'active'; $statusLabel = 'Aktif'; }
                    @endphp
                    <tr>
                        <td data-label="Produk"><div class="reloo-table-product"><a href="{{ route('products.show', $product) }}" class="reloo-table-thumb">@if ($cover)<img src="{{ $cover->url() }}" alt="{{ $product->title }}">@else<span>RELOO</span>@endif</a><div><a href="{{ route('products.show', $product) }}" class="reloo-table-title">{{ $product->title }}</a><span>{{ $product->category->name }} · {{ $product->condition->label() }}</span>@if ($product->moderation_note)<small class="reloo-moderation-note">Catatan admin: {{ $product->moderation_note }}</small>@endif</div></div></td>
                        <td data-label="Harga" class="reloo-table-price">Rp{{ number_format($product->price, 0, ',', '.') }}</td>
                        <td data-label="Stok">{{ $product->stock }}</td>
                        <td data-label="Status"><span class="reloo-product-status reloo-status-{{ $statusKey }}">{{ $statusLabel }}</span>@if ($product->trashed())<small class="d-block reloo-field-help">Riwayat produk</small>@endif</td>
                        <td data-label="Aksi"><div class="reloo-table-actions">
                            @unless ($product->trashed())
                                <a class="btn reloo-btn-small" href="{{ route('my-products.edit', $product) }}">Edit</a>
                                <form method="POST" action="{{ route('my-products.destroy', $product) }}" data-confirm="Produk ‘{{ $product->title }}’ akan dihapus dari etalase. Tindakan ini tidak dapat dibatalkan untuk produk tanpa riwayat transaksi." data-confirm-title="Hapus produk?" data-confirm-label="Ya, hapus produk" data-confirm-variant="danger">
                                    @csrf @method('DELETE')
                                    <button class="btn reloo-btn-delete" type="submit">Hapus</button>
                                </form>
                            @endunless
                            @if ($product->moderation_note && ($product->trashed() || $product->status !== \App\Enums\ProductStatus::Active))<a class="btn reloo-btn-small" href="{{ route('appeals.create', $product) }}">Ajukan banding</a>@endif
                        </div></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="reloo-pagination">{{ $products->links('pagination::bootstrap-5') }}</div>
    @endif
</main>
@endsection
