@extends('layouts.app')

@section('title', 'Pesanan Saya — RELOO')

@section('content')
<main class="container py-4 py-lg-5">
    <x-page-header
        eyebrow="RIWAYAT PEMBELIAN"
        title="Pesanan Saya"
        description="Lacak riwayat, status, dan detail setiap pesanan yang Anda buat di RELOO."
    >
        <x-slot:actions>
            <a href="{{ route('catalog.index') }}" class="btn btn-primary">Jelajahi Katalog</a>
        </x-slot:actions>
    </x-page-header>

    @if($orders->isEmpty())
        <x-empty-state
            icon="package"
            title="Belum ada pesanan"
            description="Pesanan Anda akan muncul di halaman ini setelah checkout."
        >
            <x-slot:action>
                <a href="{{ route('catalog.index') }}" class="btn btn-primary">Mulai Belanja</a>
            </x-slot:action>
        </x-empty-state>
    @else
        <section class="orders-list d-flex flex-column gap-3 gap-lg-4" aria-label="Daftar pesanan">
            @foreach($orders as $order)
                @php
                    $firstItem = $order->items->first();
                    $productCount = $order->items->count();
                    $otherCount = $productCount - 1;
                    $totalQty = $order->items->sum('quantity');
                    $cover = $firstItem?->product?->images->firstWhere('is_primary', true) ?? $firstItem?->product?->images->first();
                    $sellerName = $order->seller?->name ?? 'Akun Tidak Ditemukan';
                    $sellerActive = $order->seller?->is_active ?? false;
                @endphp
                <article class="card surface-card reloo-card order-card">
                    <div class="order-card-body">
                        <div class="order-thumb">
                            @if ($cover)
                                <img src="{{ $cover->url() }}" alt="{{ $firstItem?->product_title ?? 'Produk' }}" class="order-image">
                            @else
                                <div class="order-image order-image-placeholder" aria-hidden="true">RELOO</div>
                            @endif
                            <span class="order-code">{{ $order->order_number }}</span>
                            <span class="order-date">{{ $order->created_at->format('d/m/Y') }}</span>
                        </div>
                        <div class="order-info">
                            <div class="order-info-status d-flex align-items-center justify-content-between gap-2">
                                <x-status-badge :status="$order->status" />
                                <span class="order-status-text small">{{ $order->status->label() }}</span>
                            </div>
                            <div class="order-product-title fw-semibold">{{ $firstItem?->product_title ?? 'Produk' }}</div>
                            @if ($otherCount > 0)
                                <span class="small text-muted-reloo">+ {{ $otherCount }} produk lainnya</span>
                            @endif
                            <div class="order-seller small text-muted-reloo">{{ $sellerName }}</div>
                            <div class="order-meta small">
                                <span>{{ $totalQty }} barang</span>
                                <span class="order-meta-separator" aria-hidden="true">·</span>
                                <span>Rp{{ number_format($order->total, 0, ',', '.') }}</span>
                                <span class="order-meta-separator" aria-hidden="true">·</span>
                                <span class="order-payment">{{ strtoupper((string) ($order->payment_method ?? 'cod')) }}</span>
                            </div>
                        </div>
                        <div class="order-actions">
                            @php
                                $canCancelCard = in_array($order->status, [\App\Enums\OrderStatus::PendingConfirmation, \App\Enums\OrderStatus::Confirmed, \App\Enums\OrderStatus::ReadyForHandover], true);
                            @endphp
                            @if ($canCancelCard)
                                <form method="POST" action="{{ route('orders.update-status', $order) }}" class="order-header-action-form d-grid" data-confirm="Batalkan pesanan {{ $order->order_number }}? Stok akan dikembalikan kepada penjual." data-confirm-reason="true" data-confirm-label="Batalkan Pesanan">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status" value="cancelled">
                                    <button type="submit" class="btn btn-outline-danger btn-sm w-100 order-cancel-btn">
                                        <x-reloo-icon name="x" size="14" class="me-1" />
                                        Batalkan
                                    </button>
                                </form>
                            @endif
                            @if ($sellerActive)
                                <form method="POST" action="{{ route('orders.conversation', $order) }}" class="order-chat-form">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-primary btn-sm w-100" title="Chat Penjual">
                                        <x-reloo-icon name="message-dots" size="17" />
                                        Chat Penjual
                                    </button>
                                </form>
                            @else
                                <span class="btn btn-outline-secondary btn-sm disabled w-100 order-chat-form" style="pointer-events:none;opacity:.65;" title="Penjual tidak tersedia">
                                    <x-reloo-icon name="message-dots" size="17" />
                                    Chat Penjual
                                </span>
                            @endif
                            <a href="{{ route('orders.show', $order) }}" class="btn btn-primary btn-sm order-detail-btn">Detail Pesanan</a>
                        </div>
                    </div>
                </article>
            @endforeach
        </section>
        <div class="orders-pagination d-flex justify-content-center mt-4 mt-lg-5">
            {{ $orders->links('pagination::bootstrap-5') }}
        </div>
    @endif
</main>
@endsection
