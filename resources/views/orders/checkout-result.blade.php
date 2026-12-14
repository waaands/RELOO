@extends('layouts.app')

@section('title', 'Pesanan Berhasil — RELOO')

@section('content')
<main class="container py-5">
    <x-page-header
        eyebrow="Checkout COD berhasil"
        title="Pesanan Anda dibuat"
        description="Bayar tunai saat serah terima di titik pertemuan yang dipilih. Pesanan ini berisi produk dari satu penjual."
    />
    <div class="d-flex flex-column gap-3">
        @foreach($orders as $order)
            <article class="card surface-card reloo-card p-4">
                <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
                    <div><div class="small text-muted-reloo">Kode pesanan</div><h2 class="h5 fw-bold mb-1">{{ $order->order_number }}</h2><div class="small text-muted-reloo">Penjual: {{ $order->seller->name }}</div></div>
                    <x-status-badge :status="$order->status" />
                </div>
                <div class="my-3">
                    @foreach($order->items as $item)
                        <div class="d-flex justify-content-between gap-3 py-2 border-bottom"><span>{{ $item->product_title }} × {{ $item->quantity }}</span><span class="text-nowrap">Rp{{ number_format($item->line_total, 0, ',', '.') }}</span></div>
                    @endforeach
                </div>
                <div class="row g-3 align-items-end">
                    <div class="col-md"><div class="small text-muted-reloo">Titik pertemuan</div><div class="fw-semibold">{{ $order->meeting_point_name }}</div><div class="small text-muted-reloo">{{ $order->meeting_point_detail }}</div></div>
                    <div class="col-md-auto text-md-end"><div class="small text-muted-reloo">Total COD</div><div class="h5 fw-bold text-primary">Rp{{ number_format($order->total, 0, ',', '.') }}</div></div>
                    <div class="col-md-auto"><a href="{{ route('orders.show', $order) }}" class="btn btn-outline-primary">Detail Pesanan</a></div>
                </div>
            </article>
        @endforeach
    </div>
    <div class="d-flex gap-2 mt-4 flex-wrap"><a href="{{ route('orders.index') }}" class="btn btn-primary">Riwayat Pesanan</a><a href="{{ route('catalog.index') }}" class="btn btn-outline-secondary">Kembali ke Katalog</a></div>
</main>
@endsection
