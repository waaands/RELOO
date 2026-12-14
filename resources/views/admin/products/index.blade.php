@extends('layouts.admin')

@section('title', 'Moderasi Produk — RELOO')
@section('page-heading', 'Kelola Produk')

@section('content')
<main class="container-fluid px-0">
    <x-admin.page-header title="Kelola Produk" description="Periksa status dan riwayat moderasi. Admin dapat mengatur visibilitas, bukan mengedit informasi produk." />

    <form method="GET" action="{{ route('admin.products.index') }}" class="card admin-filter-card admin-products-filter mb-4">
        <div class="row g-3 align-items-end">
            <div class="col-12 col-lg-5">
                <label for="q" class="form-label small fw-semibold">Cari produk</label>
                <input id="q" type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari nama produk atau penjual">
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <label for="status" class="form-label small fw-semibold">Status produk</label>
                <select name="status" id="status" class="form-select">
                    @foreach (['all' => 'Semua status', 'active' => 'Aktif', 'hidden' => 'Disembunyikan', 'inactive' => 'Nonaktif', 'sold' => 'Stok habis', 'deleted' => 'Dihapus dari publik'] as $value => $label)
                        <option value="{{ $value }}" @selected($statusFilter === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-sm-6 col-lg-2">
                <label for="category_id" class="form-label small fw-semibold">Kategori</label>
                <select name="category_id" id="category_id" class="form-select">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) $categoryFilter === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-lg-2 d-grid"><button class="btn btn-primary" type="submit">Terapkan filter</button></div>
        </div>
    </form>

    <div class="admin-products-list">
        @forelse ($products as $product)
            @php
                $cover = $product->images->firstWhere('is_primary', true) ?? $product->images->first();
                $statusValue = $product->trashed() ? 'hidden' : ($product->status->value === 'active' && $product->stock < 1 ? 'sold' : $product->status);
                $statusLabel = $product->trashed()
                    ? 'Dihapus dari publik'
                    : ($product->status->value === 'hidden'
                        ? 'Disembunyikan'
                        : ($product->status->value === 'inactive'
                            ? 'Nonaktif'
                            : ($product->stock < 1 ? 'Stok habis' : 'Aktif')));
            @endphp
            <article class="card admin-product-row-card">
                <div class="admin-product-row-main">
                    <div class="admin-product-thumb">
                        @if ($cover)
                            <img src="{{ $cover->url() }}" alt="{{ $product->title }}">
                        @else
                            <span>RELOO</span>
                        @endif
                    </div>
                    <div class="admin-product-summary">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                            <h2 class="admin-product-title">{{ $product->title }}</h2>
                            <x-status-badge :status="$statusValue" :label="$statusLabel" />
                        </div>
                        <p class="admin-product-meta mb-2">
                            <span>Penjual: <strong>{{ $product->seller->name }}</strong></span>
                            <span>{{ $product->seller->email }}</span>
                            <span>{{ $product->category->name }}</span>
                        </p>
                        <div class="admin-product-facts">
                            <span>Stok <strong>{{ $product->stock }}</strong></span>
                            <span>{{ $product->order_items_count }} item transaksi</span>
                            <span>Rp{{ number_format($product->price, 0, ',', '.') }}</span>
                        </div>
                        @if ($product->moderation_note)
                            <div class="admin-product-reason"><strong>Catatan moderasi:</strong> {{ $product->moderation_note }}</div>
                        @endif
                        @if ($product->moderationEvents->isNotEmpty())
                            <details class="admin-product-history">
                                <summary>Riwayat moderasi ({{ $product->moderationEvents->count() }})</summary>
                                <ul>
                                    @foreach ($product->moderationEvents as $event)
                                        <li>{{ $event->created_at->format('d/m/Y H:i') }} · {{ $event->actor_name }} · {{ str_replace('_', ' ', $event->action) }}@if($event->reason) — {{ $event->reason }}@endif</li>
                                    @endforeach
                                </ul>
                            </details>
                        @endif
                    </div>
                    <div class="admin-product-controls">
                        <a href="{{ route('admin.products.show', $product) }}" class="btn btn-outline-secondary btn-sm">Lihat detail</a>
                        @if (! $product->trashed())
                            <details class="admin-product-actions">
                                <summary><span>Kelola produk</span><span class="admin-product-actions-caption">Moderasi atau hapus</span></summary>
                                <div class="admin-product-actions-body">
                                    <form method="POST" action="{{ route('admin.products.moderate', $product) }}" class="admin-product-action-form admin-product-moderate-form">
                                        @csrf
                                        <div>
                                            <label class="form-label" for="status-{{ $product->id }}">Status moderasi</label>
                                            <select id="status-{{ $product->id }}" name="status" class="form-select form-select-sm">
                                                <option value="active" @selected($product->status->value === 'active')>Aktifkan</option>
                                                <option value="hidden" @selected($product->status->value === 'hidden')>Sembunyikan</option>
                                                <option value="inactive" @selected($product->status->value === 'inactive')>Nonaktifkan</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="form-label" for="reason-{{ $product->id }}">Alasan tindakan</label>
                                            <input id="reason-{{ $product->id }}" name="reason" class="form-control form-control-sm" required minlength="10" maxlength="1500" placeholder="Tuliskan alasan (min. 10 karakter)">
                                        </div>
                                        <button class="btn btn-primary btn-sm" type="submit">Simpan moderasi</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.products.remove', $product) }}" class="admin-product-action-form admin-product-remove-form">
                                        @csrf
                                        @method('DELETE')
                                        <div>
                                            <label class="form-label" for="remove-reason-{{ $product->id }}">Hapus dari katalog publik</label>
                                            <input id="remove-reason-{{ $product->id }}" name="reason" class="form-control form-control-sm" required minlength="10" maxlength="1500" placeholder="Alasan penghapusan (min. 10 karakter)">
                                        </div>
                                        <button class="btn btn-outline-danger btn-sm" type="submit">Hapus dari katalog</button>
                                    </form>
                                </div>
                            </details>
                        @else
                            @if ($product->order_items_count === 0)
                                <a href="{{ route('admin.products.confirm-delete', $product) }}" class="btn btn-outline-danger btn-sm">Hapus permanen</a>
                            @else
                                <span class="admin-product-locked">Penghapusan permanen dikunci karena produk memiliki riwayat transaksi.</span>
                            @endif
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <div class="card surface-card reloo-card"><x-empty-state icon="package" title="Tidak ada produk untuk filter ini" description="Coba ubah kata kunci atau filter status." /></div>
        @endforelse
    </div>
    <div class="admin-pagination">{{ $products->links('pagination::bootstrap-5') }}</div>
</main>
@endsection
