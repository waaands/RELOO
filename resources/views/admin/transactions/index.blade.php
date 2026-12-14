@extends('layouts.admin')

@section('title', 'Kelola Transaksi — RELOO')
@section('page-heading', 'Kelola Transaksi')

@section('content')
<div class="container-fluid px-0">
    <x-admin.page-header title="Kelola Transaksi" description="Pantau pesanan COD, pihak yang bertransaksi, dan titik pertemuan." />
    <form method="GET" class="card admin-filter-card mb-3"><div class="row g-2 align-items-end"><div class="col-lg-4"><label for="q" class="form-label small fw-semibold">Cari pesanan</label><input id="q" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" type="search" placeholder="Nomor pesanan, pembeli, atau penjual"></div><div class="col-lg-2"><label for="status" class="form-label small fw-semibold">Status</label><select id="status" name="status" class="form-select"><option value="">Semua status</option>@foreach ($statuses as $status)<option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>@endforeach</select></div><div class="col-lg-2"><label for="date_from" class="form-label small fw-semibold">Dari tanggal</label><input id="date_from" name="date_from" type="date" value="{{ $filters['date_from'] ?? '' }}" class="form-control"></div><div class="col-lg-2"><label for="date_to" class="form-label small fw-semibold">Sampai tanggal</label><input id="date_to" name="date_to" type="date" value="{{ $filters['date_to'] ?? '' }}" class="form-control"></div><div class="col-lg-2 d-grid"><button class="btn btn-primary btn-search" type="submit">Cari</button></div></div></form>
    <div class="card admin-table-card"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th class="ps-4">Pesanan</th><th>Pembeli</th><th>Penjual</th><th>Jumlah</th><th>Titik Pertemuan</th><th>Total</th><th>Status</th><th class="pe-4"></th></tr></thead><tbody>
        @forelse ($orders as $order)<tr><td class="ps-4"><div class="fw-semibold">{{ $order->order_number }}</div><div class="small text-muted-reloo">{{ $order->created_at->format('d/m/Y H:i') }}</div></td><td>{{ $order->buyer?->is_active ? $order->buyer->name : 'Akun Tidak Ditemukan' }}</td><td>{{ $order->seller?->is_active ? $order->seller->name : 'Akun Tidak Ditemukan' }}</td><td>{{ $order->items->sum('quantity') }}</td><td>{{ $order->meeting_point_name }}</td><td>Rp{{ number_format($order->total, 0, ',', '.') }}</td><td><x-status-badge :status="$order->status" /></td><td class="pe-4 text-end"><a href="{{ route('admin.transactions.show', $order) }}" class="btn btn-sm btn-outline-primary">Detail</a></td></tr>
        @empty<tr><td colspan="8" class="p-0 border-0"><x-empty-state icon="shopping-cart" title="Belum ada transaksi" description="Transaksi COD akan tampil di sini." /></td></tr>@endforelse
    </tbody></table></div></div><div class="admin-pagination">{{ $orders->links('pagination::bootstrap-5') }}</div>
</div>
@endsection
