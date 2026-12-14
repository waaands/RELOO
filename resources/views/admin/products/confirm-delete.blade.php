@extends('layouts.admin')

@section('title', 'Hapus Produk Permanen — RELOO')
@section('page-heading', 'Konfirmasi Hapus Produk')

@section('content')
<main class="container-fluid px-0"><div class="row justify-content-center"><div class="col-lg-8">
    <x-admin.page-header title="Hapus Produk Permanen" :description="'Penjual: '.($product->seller?->name ?? 'Akun Tidak Ditemukan')" />
    <div class="card admin-table-card p-4"><h2 class="h5 fw-bold">{{ $product->title }}</h2>
        @if ($product->orderItems()->exists())
            <div class="alert alert-danger mt-3 mb-0">Produk memiliki riwayat transaksi. Penghapusan permanen diblokir.</div>
        @else
            <div class="alert alert-warning mt-3">Foto produk akan dihapus setelah data dihapus. Snapshot moderasi dan log tetap disimpan.</div>
            @if ($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
            <form method="POST" action="{{ route('admin.products.destroy', $product) }}" data-confirm="Penghapusan produk ini permanen. Lanjutkan?" data-confirm-label="Ya, Hapus">@csrf @method('DELETE')
                <div class="mb-3"><label for="confirmation" class="form-label fw-semibold">Ketik judul produk untuk konfirmasi</label><input id="confirmation" name="confirmation" class="form-control" required></div>
                <div class="mb-4"><label for="reason" class="form-label fw-semibold">Alasan penghapusan</label><textarea id="reason" name="reason" class="form-control" rows="3" minlength="10" maxlength="1500" required></textarea></div>
                <button class="btn btn-danger" type="submit">Hapus Produk Permanen</button>
            </form>
        @endif
    </div>
</div></div></main>
@endsection
