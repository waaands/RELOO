@extends('layouts.admin')

@section('title', 'Banding Moderasi — RELOO')
@section('page-heading', 'Banding Moderasi')

@section('content')
<main class="container-fluid px-0">
    <x-admin.page-header title="Banding Moderasi" description="Peninjauan banding dari penjual atas keputusan moderasi produk.">
        <x-slot:actions><a href="{{ route('admin.feedback.index') }}" class="btn btn-outline-secondary btn-sm">Laporan & Masukan</a></x-slot:actions>
    </x-admin.page-header>

    <form method="GET" class="card admin-filter-card mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-6"><label for="q" class="form-label small fw-semibold">Cari</label><input id="q" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="Nama/email penjual atau judul produk"></div>
            <div class="col-md-3"><label for="status" class="form-label small fw-semibold">Status</label><select id="status" name="status" class="form-select"><option value="">Semua</option>@foreach($statuses as $status)<option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>@endforeach</select></div>
            <div class="col-md-3 d-grid"><button class="btn btn-primary btn-search" type="submit">Cari</button></div>
        </div>
    </form>

    <div class="card admin-table-card">
        <div class="table-responsive">
            <table class="table admin-table align-middle mb-0">
                <thead><tr><th class="ps-4">Produk</th><th>Penjual</th><th>Keputusan Asal</th><th>Status Banding</th><th>Tanggal</th><th class="pe-4"></th></tr></thead>
                <tbody>
                @forelse($appeals as $appeal)
                    <tr>
                        <td class="ps-4">{{ $appeal->product?->title ?? 'Produk dihapus' }}</td>
                        <td><div>{{ $appeal->user?->name ?? 'Akun Tidak Ditemukan' }}</div><div class="small text-muted-reloo">{{ $appeal->user?->email ?? '-' }}</div></td>
                        <td class="small">{{ str_replace('_', ' ', $appeal->moderationEvent?->action ?? '-') }}</td>
                        <td><x-status-badge :status="$appeal->status->value" :label="$appeal->status->label()" /></td>
                        <td class="small text-muted-reloo">{{ $appeal->created_at?->format('d/m/Y H:i') }}</td>
                        <td class="pe-4 text-end"><a href="{{ route('admin.appeals.show', $appeal) }}" class="btn btn-sm btn-outline-primary">Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-0 border-0"><x-empty-state icon="flag" title="Belum ada banding moderasi" description="Banding dari penjual akan tampil di sini." /></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="admin-pagination">{{ $appeals->links('pagination::bootstrap-5') }}</div>
</main>
@endsection
