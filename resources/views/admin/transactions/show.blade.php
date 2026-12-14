@extends('layouts.admin')

@section('title', 'Detail Transaksi — RELOO')
@section('page-heading', 'Detail Transaksi')

@section('content')
<div class="container-fluid px-0">
    <x-admin.page-header :title="$order->order_number" :description="'Dibuat '.$order->created_at->format('d/m/Y H:i')">
        <x-slot:actions><x-status-badge :status="$order->status" size="lg" /></x-slot:actions>
    </x-admin.page-header>
    <div class="row g-3">
        <div class="col-xl-8">
            <section class="card admin-table-card mb-3">
                <div class="px-4 pt-4"><h2 class="h5 fw-bold">Item Pesanan</h2></div>
                <div class="table-responsive"><table class="table align-middle mb-0">
                    <thead><tr><th class="ps-4">Produk</th><th>Harga Satuan</th><th>Jumlah</th><th class="pe-4">Subtotal</th></tr></thead>
                    <tbody>
                        @foreach($order->items as $item)
                            <tr><td class="ps-4">@if($item->product)<a href="{{ route('admin.products.show', $item->product) }}" class="text-decoration-none">{{ $item->product_title }}</a>@else{{ $item->product_title }}@endif</td><td>Rp{{ number_format($item->unit_price, 0, ',', '.') }}</td><td>{{ $item->quantity }}</td><td class="pe-4">Rp{{ number_format($item->line_total, 0, ',', '.') }}</td></tr>
                        @endforeach
                    </tbody>
                    <tfoot><tr><th colspan="3" class="ps-4">Total COD</th><th class="pe-4">Rp{{ number_format($order->total, 0, ',', '.') }}</th></tr></tfoot>
                </table></div>
            </section>
            <section class="card admin-table-card p-4">
                <h2 class="h5 fw-bold">Pembeli dan Penjual</h2>
                <div class="row g-3">
                    <div class="col-md-6"><div class="small text-muted-reloo">Pembeli</div><div class="fw-semibold">{{ $order->buyer?->is_active ? $order->buyer->name : 'Akun Tidak Ditemukan' }}</div>@if($order->buyer?->is_active)<div class="small">{{ $order->buyer->email }}</div>@endif</div>
                    <div class="col-md-6"><div class="small text-muted-reloo">Penjual</div><div class="fw-semibold">{{ $order->seller?->is_active ? $order->seller->name : 'Akun Tidak Ditemukan' }}</div>@if($order->seller?->is_active)<div class="small">{{ $order->seller->email }}</div>@endif</div>
                </div>
            </section>
        </div>
        <div class="col-xl-4">
            <section class="card admin-table-card p-4 mb-3">
                <h2 class="h5 fw-bold">Serah Terima COD</h2>
                <div class="small text-muted-reloo">Titik pertemuan</div><div class="fw-semibold">{{ $order->meeting_point_name }}</div>
                @if($order->meeting_point_detail)<div class="mt-2">{{ $order->meeting_point_detail }}</div>@endif
                @if($order->meeting_note)<div class="small text-muted-reloo mt-2">Catatan: {{ $order->meeting_note }}</div>@endif
                <div class="small mt-3">Pembayaran tunai saat barang diserahterimakan.</div>
                @if($order->cancellation_reason)<div class="alert alert-secondary mt-3 mb-0"><strong>Alasan pembatalan:</strong> {{ $order->cancellation_reason }}</div>@endif
            </section>
            <section class="card admin-table-card p-4 mb-3"><h2 class="h5 fw-bold">Riwayat Perubahan Status</h2><div class="list-group list-group-flush">@foreach($order->statusHistory() as $event)<div class="list-group-item px-0 py-3"><div class="d-flex justify-content-between gap-3"><span class="fw-semibold">{{ $event['status']->label() }}</span><time class="small text-muted-reloo text-nowrap">{{ $event['at']->format('d/m/Y H:i') }}</time></div>@if($event['reason'])<div class="small text-muted-reloo mt-1">{{ $event['reason'] }}</div>@endif</div>@endforeach</div></section>
            <section class="card admin-table-card p-4"><h2 class="h5 fw-bold">Pemantauan Admin</h2><p class="small text-muted-reloo mb-0">Halaman ini bersifat read-only. Perubahan status dilakukan oleh pembeli atau penjual sesuai alur transaksi.</p></section>
        </div>
    </div>
</div>
@endsection
