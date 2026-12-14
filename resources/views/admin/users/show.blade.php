@extends('layouts.admin')

@section('title', 'Detail User — RELOO')
@section('page-heading', 'Detail User')

@section('content')
<div class="container-fluid px-0">
    <x-admin.page-header :title="$managedUser->name" :description="$managedUser->email">
        <x-slot:actions>
            <a href="{{ route('admin.users.edit', $managedUser) }}" class="btn btn-outline-primary">Ubah Informasi</a>
            @if (auth()->user()?->isAdminOperator() && $managedUser->id !== 1 && $managedUser->anonymized_at === null)
                <form method="POST" action="{{ route('admin.users.destroy', $managedUser) }}" class="d-inline" data-confirm="Akun ini akan dianonimkan. Produk dan transaksi aktif akan diproses sesuai aturan. Transaksi selesai/dibatalkan, chat, dan pesan tetap dipertahankan. Lanjutkan?">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-outline-danger">Hapus Akun</button>
                </form>
            @endif
        </x-slot:actions>
    </x-admin.page-header>
    <div class="row g-3 mb-4">
        @foreach ([['Produk', $managedUser->products_count], ['Pembelian', $managedUser->buyer_orders_count], ['Penjualan', $managedUser->seller_orders_count]] as [$label, $count])<div class="col-sm-4"><x-stat-card :label="$label" :value="number_format($count)" /></div>@endforeach
    </div>
    <div class="row g-3">
        <div class="col-xl-4"><section class="card admin-table-card p-4 h-100"><h2 class="h5 fw-bold">Informasi akun</h2><dl class="mb-0"><dt class="small text-muted-reloo mt-3">Nomor telepon</dt><dd>{{ $managedUser->phone ?? '—' }}</dd><dt class="small text-muted-reloo">Tentang</dt><dd class="mb-0">{{ $managedUser->bio ?? '—' }}</dd></dl></section></div>
        <div class="col-xl-8"><section class="card admin-table-card"><div class="px-4 pt-4"><h2 class="h5 fw-bold">Produk milik user</h2></div><div class="list-group list-group-flush">
            @forelse ($products as $product)<div class="list-group-item px-4 py-3 d-flex justify-content-between gap-3"><span><span class="d-block fw-semibold">{{ $product->title }}</span><span class="small text-muted-reloo">{{ $product->category->name }} · Rp{{ number_format($product->price, 0, ',', '.') }}</span>@if($product->moderation_note)<span class="d-block small text-warning-emphasis">Catatan: {{ $product->moderation_note }}</span>@endif</span><x-status-badge :status="$product->trashed() ? 'hidden' : ($product->stock < 1 ? 'sold' : $product->status)" :label="$product->trashed() ? 'Dihapus' : ($product->stock < 1 ? 'Terjual' : ucfirst($product->status->value))" /></div>@empty<div class="p-4"><x-empty-state icon="package" title="Belum ada produk" description="Produk milik pengguna ini akan tampil di sini." /></div>@endforelse
        </div></section></div>
        <div class="col-12"><section class="card admin-table-card"><div class="px-4 pt-4"><h2 class="h5 fw-bold">Transaksi terkait</h2></div><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th class="ps-4">Nomor</th><th>Pembeli</th><th>Penjual</th><th>Status</th><th class="pe-4"></th></tr></thead><tbody>
            @forelse ($transactions as $order)<tr><td class="ps-4">{{ $order->order_number }}</td><td>{{ $order->buyer?->is_active ? $order->buyer->name : 'Akun Tidak Ditemukan' }}</td><td>{{ $order->seller?->is_active ? $order->seller->name : 'Akun Tidak Ditemukan' }}</td><td><x-status-badge :status="$order->status" /></td><td class="pe-4 text-end"><a href="{{ route('admin.transactions.show', $order) }}" class="btn btn-sm btn-light">Detail</a></td></tr>@empty<tr><td colspan="5" class="p-0 border-0"><x-empty-state icon="shopping-cart" title="Belum ada transaksi" description="Transaksi pengguna ini akan tampil di sini." /></td></tr>@endforelse
        </tbody></table></div></section></div>
    </div>
</div>
@endsection
