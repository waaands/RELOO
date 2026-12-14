@extends('layouts.admin')

@section('title', 'Laporan & Masukan — RELOO')
@section('page-heading', 'Laporan & Masukan')

@section('content')
<main class="container-fluid px-0">
    <x-admin.page-header title="Laporan & Masukan" description="Kelola laporan produk, saran, kritik, dan bug dari pengguna.">
        <x-slot:actions>
            <a href="{{ route('admin.appeals.index') }}" class="btn btn-outline-primary btn-sm">Lihat Banding Moderasi</a>
        </x-slot:actions>
    </x-admin.page-header>

    <form method="GET" class="card admin-filter-card mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-lg-4"><label for="q" class="form-label small fw-semibold">Cari</label><input id="q" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" type="search" placeholder="Judul, nama, atau email pelapor"></div>
            <div class="col-lg-2"><label for="type" class="form-label small fw-semibold">Jenis</label><select id="type" name="type" class="form-select"><option value="">Semua</option>@foreach($types as $type)<option value="{{ $type->value }}" @selected(($filters['type'] ?? '') === $type->value)>{{ $type->label() }}</option>@endforeach</select></div>
            <div class="col-lg-2"><label for="status" class="form-label small fw-semibold">Status</label><select id="status" name="status" class="form-select"><option value="">Semua</option>@foreach($statuses as $status)<option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>@endforeach</select></div>
            <div class="col-lg-2"><label for="date_from" class="form-label small fw-semibold">Dari</label><input id="date_from" name="date_from" type="date" value="{{ $filters['date_from'] ?? '' }}" class="form-control"></div>
            <div class="col-lg-2"><label for="date_to" class="form-label small fw-semibold">Sampai</label><input id="date_to" name="date_to" type="date" value="{{ $filters['date_to'] ?? '' }}" class="form-control"></div>
            <div class="col-12 d-flex gap-2"><button class="btn btn-primary btn-search" type="submit">Cari</button><a href="{{ route('admin.feedback.index') }}" class="btn btn-light">Reset</a></div>
        </div>
    </form>

    <div class="card admin-table-card">
        <div class="table-responsive">
            <table class="table admin-table align-middle mb-0">
                <thead><tr><th class="ps-4">Judul</th><th>Jenis</th><th>Pelapor</th><th>Produk</th><th>Tanggal</th><th>Status</th><th class="pe-4"></th></tr></thead>
                <tbody>
                @forelse($feedbacks as $feedback)
                    <tr>
                        <td class="ps-4"><div class="fw-semibold">{{ $feedback->title }}</div></td>
                        <td>{{ $feedback->type->label() }}</td>
                        <td><div>{{ $feedback->user?->name ?? 'Akun Tidak Ditemukan' }}</div><div class="small text-muted-reloo">{{ $feedback->user?->email ?? '-' }}</div></td>
                        <td>{{ $feedback->product?->title ?? '—' }}</td>
                        <td class="small text-muted-reloo">{{ $feedback->created_at?->format('d/m/Y H:i') }}</td>
                        <td><x-status-badge :status="$feedback->status->value" :label="$feedback->status->label()" /></td>
                        <td class="pe-4 text-end"><a href="{{ route('admin.feedback.show', $feedback) }}" class="btn btn-sm btn-outline-primary">Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="p-0 border-0"><x-empty-state icon="flag" title="Belum ada laporan/masukan" description="Laporan dari pengguna akan tampil di sini." /></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="admin-pagination">{{ $feedbacks->links('pagination::bootstrap-5') }}</div>
</main>
@endsection
