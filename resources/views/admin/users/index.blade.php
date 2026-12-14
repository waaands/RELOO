@extends('layouts.admin')

@section('title', 'Kelola User — RELOO')
@section('page-heading', 'Kelola User')

@section('content')
<div class="container-fluid px-0">
    <x-admin.page-header title="Kelola User" description="Lihat aktivitas akun dan perbarui informasi profil. Role dan penghapusan akun tidak tersedia di halaman Admin." />
    <form method="GET" class="card admin-filter-card mb-3"><div class="row g-2 align-items-end">
        <div class="col-md-10"><label class="form-label small fw-semibold" for="q">Cari user</label><input id="q" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" type="search" placeholder="Nama atau email"></div>
        <div class="col-md-2 d-grid"><button class="btn btn-primary btn-search" type="submit">Cari</button></div>
    </div></form>
    <div class="card admin-table-card"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th class="ps-4">Pengguna</th><th>Produk</th><th>Transaksi</th><th>Status</th><th class="pe-4"></th></tr></thead><tbody>
        @forelse ($users as $user)
            <tr><td class="ps-4"><div class="fw-semibold">{{ $user->name }}</div><div class="small text-muted-reloo">{{ $user->email }}</div></td><td>{{ $user->products_count }}</td><td>{{ $user->buyer_orders_count + $user->seller_orders_count }}</td><td><x-status-badge :status="$user->is_active ? 'active' : 'inactive'" :label="$user->is_active ? 'Aktif' : 'Nonaktif'" /></td><td class="pe-4 text-end"><a href="{{ route('admin.users.show', $user) }}" class="btn btn-sm btn-outline-primary">Detail</a></td></tr>
        @empty<tr><td colspan="5" class="p-0 border-0"><x-empty-state icon="search" title="Tidak ada pengguna yang cocok" description="Coba kata kunci atau filter yang berbeda." /></td></tr>@endforelse
    </tbody></table></div></div><div class="admin-pagination">{{ $users->links('pagination::bootstrap-5') }}</div>
</div>
@endsection
