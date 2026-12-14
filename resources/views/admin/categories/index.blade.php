@extends('layouts.admin')

@section('title', 'Kelola Kategori — RELOO')
@section('page-heading', 'Kelola Kategori')

@section('content')
<div class="container-fluid px-0">
    <x-admin.page-header title="Kelola Kategori" description="Kategori yang dihapus akan memindahkan seluruh produknya ke kategori Lainnya. Kategori Lainnya tidak dapat dihapus.">
        <x-slot:actions><a href="{{ route('admin.categories.create') }}" class="btn btn-primary">Tambah Kategori</a></x-slot:actions>
    </x-admin.page-header>
    @if ($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    <form method="GET" class="card admin-filter-card mb-3"><div class="row g-2 align-items-end"><div class="col-md-7"><label for="q" class="form-label small fw-semibold">Cari kategori</label><input id="q" name="q" value="{{ $filters['q'] ?? '' }}" type="search" class="form-control" placeholder="Nama atau deskripsi"></div><div class="col-md-3"><label for="status" class="form-label small fw-semibold">Status</label><select id="status" name="status" class="form-select"><option value="all">Semua</option><option value="active" @selected(($filters['status'] ?? 'all') === 'active')>Aktif</option><option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Nonaktif</option></select></div><div class="col-md-2 d-grid"><button class="btn btn-primary btn-search" type="submit">Cari</button></div></div></form>
    <div class="card admin-table-card"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th class="ps-4">Kategori</th><th>Urutan</th><th>Produk</th><th>Status</th><th class="pe-4 text-end">Aksi</th></tr></thead><tbody>
        @forelse ($categories as $category)<tr><td class="ps-4"><div class="fw-semibold">{{ $category->name }}</div><div class="small text-muted-reloo">{{ $category->description ?: $category->slug }}</div></td><td>{{ $category->sort_order }}</td><td>{{ $category->products_count }}</td><td><x-status-badge :status="$category->is_active ? 'active' : 'inactive'" :label="$category->is_active ? 'Aktif' : 'Nonaktif'" /></td><td class="pe-4 text-end"><div class="d-inline-flex gap-2"><a href="{{ route('admin.categories.edit', $category) }}" class="btn btn-sm btn-outline-primary">Ubah</a>@if($category->slug !== 'lainnya' && mb_strtolower(trim($category->name)) !== 'lainnya')<form method="POST" action="{{ route('admin.categories.destroy', $category) }}" data-confirm="Hapus kategori ini? Produk di dalamnya akan dipindahkan ke kategori Lainnya.">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button></form>@endif</div></td></tr>@empty<tr><td colspan="5" class="p-0 border-0"><x-empty-state icon="package" title="Belum ada kategori" description="Kategori baru akan tampil di sini." /></td></tr>@endforelse
    </tbody></table></div></div><div class="admin-pagination">{{ $categories->links('pagination::bootstrap-5') }}</div>
</div>
@endsection
