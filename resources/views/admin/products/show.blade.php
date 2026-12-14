@extends('layouts.admin')

@section('title', 'Detail Produk — RELOO')
@section('page-heading', 'Detail Produk')

@section('content')
<main class="container-fluid px-0">
    <x-admin.page-header :title="$product->title" description="Informasi produk dan riwayat moderasi."
    />
    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card admin-table-card p-3">
                <div class="row g-2">
                    @forelse ($product->images as $image)
                        <div class="col-6"><img src="{{ $image->url() }}" alt="{{ $product->title }}" class="img-fluid rounded" style="aspect-ratio: 1; object-fit: cover;"></div>
                    @empty
                        <div class="p-3"><x-empty-state icon="image" title="Tidak ada foto produk" description="Produk ini belum memiliki foto." /></div>
                    @endforelse
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card admin-table-card p-4">
                <div class="d-flex justify-content-between align-items-start gap-3"><h2 class="h4 fw-bold">{{ $product->title }}</h2><x-status-badge :status="$product->trashed() ? 'hidden' : ($product->stock < 1 ? 'sold' : $product->status)" :label="$product->trashed() ? 'Dihapus' : ($product->stock < 1 ? 'Stok Habis' : ucfirst($product->status->value))" /></div>
                <dl class="row mb-0">
                    <dt class="col-sm-4 text-muted-reloo">Harga</dt><dd class="col-sm-8">Rp{{ number_format($product->price, 0, ',', '.') }}</dd>
                    <dt class="col-sm-4 text-muted-reloo">Kategori</dt><dd class="col-sm-8">{{ $product->category?->name ?? '—' }}</dd>
                    <dt class="col-sm-4 text-muted-reloo">Kondisi</dt><dd class="col-sm-8">{{ $product->condition?->label() ?? '—' }}</dd>
                    <dt class="col-sm-4 text-muted-reloo">Stok</dt><dd class="col-sm-8">{{ $product->stock }}</dd>
                    <dt class="col-sm-4 text-muted-reloo">Penjual</dt><dd class="col-sm-8">{{ $product->seller?->name ?? 'Akun Tidak Ditemukan' }}</dd>
                    <dt class="col-sm-4 text-muted-reloo">Dibuat</dt><dd class="col-sm-8">{{ $product->created_at?->format('d/m/Y H:i') }}</dd>
                    <dt class="col-sm-4 text-muted-reloo">Diperbarui</dt><dd class="col-sm-8">{{ $product->updated_at?->format('d/m/Y H:i') }}</dd>
                </dl>
                <hr><h3 class="h6 fw-bold">Deskripsi</h3><p class="mb-0">{{ $product->description }}</p>
            </div>
        </div>
    </div>

    <section class="card admin-table-card p-4 mt-3">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
            <div><h2 class="h5 fw-bold mb-1">Moderasi Produk</h2><p class="small text-muted-reloo mb-0">Admin hanya dapat menyembunyikan, menonaktifkan, atau menghapus produk. Nama, harga, stok, deskripsi, dan foto tidak dapat diubah dari area Admin.</p></div>
            @if ($product->trashed())
                @if ($product->orderItems()->exists())
                    <span class="small text-muted-reloo">Penghapusan permanen dikunci karena produk memiliki riwayat transaksi.</span>
                @else
                    <a href="{{ route('admin.products.confirm-delete', $product) }}" class="btn btn-danger btn-sm">Hapus Permanen</a>
                @endif
            @endif
        </div>
        @if (! $product->trashed())
            <div class="row g-3 mt-1">
                <div class="col-lg-6">
                    <form method="POST" action="{{ route('admin.products.moderate', $product) }}" class="d-flex flex-column gap-2">
                        @csrf
                        <label for="moderation-status" class="form-label fw-semibold mb-0">Status moderasi</label>
                        <select id="moderation-status" name="status" class="form-select">
                            <option value="hidden">Sembunyikan</option>
                            <option value="inactive">Nonaktifkan</option>
                            <option value="active">Aktifkan</option>
                        </select>
                        <input name="reason" class="form-control" required minlength="10" maxlength="1500" placeholder="Alasan moderasi (wajib)">
                        <button class="btn btn-primary" type="submit">Simpan Moderasi</button>
                    </form>
                </div>
                <div class="col-lg-6">
                    <form method="POST" action="{{ route('admin.products.remove', $product) }}" class="d-flex flex-column gap-2">
                        @csrf
                        @method('DELETE')
                        <label for="remove-reason" class="form-label fw-semibold mb-0">Hapus dari katalog</label>
                        <input id="remove-reason" name="reason" class="form-control" required minlength="10" maxlength="1500" placeholder="Alasan menghapus dari katalog (wajib)">
                        <button class="btn btn-outline-danger" type="submit">Hapus dari Katalog</button>
                    </form>
                </div>
            </div>
        @endif

        <hr>
        <h3 class="h6 fw-bold">Riwayat Moderasi</h3>
        @forelse ($product->moderationEvents as $event)
            <div class="border-start border-2 ps-3 mb-3">
                <div class="small text-muted-reloo">{{ $event->created_at?->format('d/m/Y H:i') }} · {{ $event->actor_name }}</div>
                <div class="fw-semibold">{{ str_replace('_', ' ', ucfirst($event->action)) }}</div>
                @if ($event->reason)<div class="small">{{ $event->reason }}</div>@endif
            </div>
        @empty
            <p class="text-muted-reloo mb-0">Belum ada tindakan moderasi.</p>
        @endforelse
    </section>
</main>
@endsection
