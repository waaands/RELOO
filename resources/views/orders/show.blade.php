@extends('layouts.app')

@section('title', 'Detail Pesanan '.$order->order_number.' — RELOO')

@section('content')
<main class="container py-4 py-lg-5">
    <a href="{{ route('orders.index') }}" class="order-back-link reloo-link small text-decoration-none d-inline-flex align-items-center gap-2 mb-3">
        <x-reloo-icon name="arrow-left" size="17" />
        <span>Kembali ke Pesanan Saya</span>
    </a>
    <x-page-header
        eyebrow="Detail Pesanan"
        :title="$order->order_number"
        :description="$order->created_at->format('d/m/Y H:i').' · Penjual '.($order->seller?->name ?? 'Akun Tidak Ditemukan')"
    >
        <x-slot:actions>
            <x-status-badge :status="$order->status" size="lg" data-order-status-badge />
            @if ($canCancel)
                <form method="POST" action="{{ route('orders.update-status', $order) }}" class="order-header-action-form" data-order-status-ajax data-order-actor="buyer" data-confirm="Batalkan pesanan ini? Stok akan dikembalikan kepada penjual." data-confirm-reason="true" data-confirm-label="Batalkan Pesanan">
                    @csrf @method('PATCH')
                    <input type="hidden" name="status" value="cancelled">
                    <button type="submit" class="btn btn-outline-danger order-header-action-btn">Batalkan Pesanan</button>
                </form>
            @endif
            @if($order->status === \App\Enums\OrderStatus::ReadyForHandover)
                <form method="POST" action="{{ route('orders.update-status', $order) }}" class="order-header-action-form" data-order-status-ajax data-order-actor="buyer" data-confirm="Konfirmasi bahwa barang sudah diterima?" data-confirm-variant="primary" data-confirm-label="Ya, Konfirmasi">
                    @csrf @method('PATCH')
                    <input type="hidden" name="status" value="completed">
                    <button type="submit" class="btn btn-primary order-header-action-btn">Konfirmasi Barang Diterima</button>
                </form>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="row g-4 g-lg-5">
        <div class="col-lg-8">
            <section class="card surface-card reloo-card mb-4">
                <div class="card-body p-0">
                    <div class="orders-products-header d-flex align-items-center justify-content-between gap-2 p-3 border-bottom">
                        <h2 class="h5 fw-bold mb-0">Barang Pesanan</h2>
                        <span class="small text-muted-reloo">{{ $order->items->count() }} produk</span>
                    </div>
                    <div class="table-responsive border-0">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th class="ps-4" scope="col" style="width: 110px;">Foto</th>
                                    <th scope="col">Produk</th>
                                    <th scope="col" class="text-end" style="width: 140px;">Harga</th>
                                    <th scope="col" class="text-end" style="width: 110px;">Jumlah</th>
                                    <th scope="col" class="text-end pe-4" style="width: 150px;">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($order->items as $item)
                                    @php
                                        $itemCover = $item->product?->images->firstWhere('is_primary', true) ?? $item->product?->images->first();
                                    @endphp
                                    <tr>
                                        <td class="ps-4">
                                            <div class="order-item-thumb">
                                                @if ($itemCover)
                                                    <img src="{{ $itemCover->url() }}" alt="{{ $item->product_title }}">
                                                @else
                                                    <span class="order-item-placeholder d-grid place-items-center" aria-hidden="true">R</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td>
                                            <div class="fw-semibold">{{ $item->product_title }}</div>
                                            @if($item->product)
                                                <a href="{{ route('products.show', $item->product) }}" class="text-decoration-none small text-primary">Lihat produk</a>
                                            @endif
                                        </td>
                                        <td class="text-end">Rp{{ number_format($item->unit_price, 0, ',', '.') }}</td>
                                        <td class="text-end">{{ $item->quantity }}</td>
                                        <td class="text-end pe-4 fw-semibold">Rp{{ number_format($item->line_total, 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                                <tr class="order-table-total">
                                    <td colspan="4" class="ps-4">Total pembayaran</td>
                                    <td class="text-end pe-4 fw-bold">Rp{{ number_format($order->total, 0, ',', '.') }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <section class="card surface-card reloo-card mb-4">
                <div class="card-body">
                    <h2 class="h5 fw-bold mb-3">Riwayat Status</h2>
                    <div class="order-timeline" data-order-timeline>
                        @php
                            $history = $order->statusHistory();
                            $lastIndex = count($history) - 1;
                        @endphp
                        @foreach($history as $index => $event)
                            @php
                                $isLast = $index === $lastIndex;
                                $isCurrent = $event['status'] === $order->status;
                            @endphp
                            <div class="timeline-item d-flex align-items-start mb-4 position-relative @if($isCurrent) fw-semibold @endif">
                                <span class="timeline-marker flex-shrink-0 @if($isCurrent) timeline-marker-active @else timeline-marker-done @endif"></span>
                                @if (!$isLast)
                                    <span class="timeline-line position-absolute"></span>
                                @endif
                                <div class="timeline-content ms-3">
                                    <div class="d-flex justify-content-between align-items-baseline gap-2">
                                        <span class="timeline-status {{ $isCurrent ? 'fw-bold text-primary' : 'text-secondary' }}">{{ $event['status']->label() }}</span>
                                        <time class="timeline-time small text-muted-reloo">{{ $event['at']->format('d/m/Y H:i') }}</time>
                                    </div>
                                    @if($event['reason'])
                                        <div class="timeline-reason small text-muted-reloo mt-1">{{ $event['reason'] }}</div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>

            @if($order->cancellation_reason)
                <div class="alert alert-secondary">
                    <strong>Alasan pembatalan:</strong> {{ $order->cancellation_reason }}
                </div>
            @endif
        </div>

        <div class="col-lg-4">
            <section class="card surface-card reloo-card mb-4">
                <div class="card-body p-3">
                    <h2 class="h5 fw-bold mb-3">Informasi Penjual</h2>
                    <div class="d-flex align-items-start gap-3 mb-3">
                        <div class="flex-shrink-0">
                            <x-user-avatar :user="$seller ?? $order->seller" size="md" />
                        </div>
                        <div>
                            <div class="fw-semibold">{{ $seller?->name ?? 'Akun Tidak Ditemukan' }}</div>
                            @if($seller && $seller->anonymized_at !== null)
                                <div class="small text-muted-reloo">Akun penjual tidak tersedia (dianonimkan).</div>
                            @else
                                <div class="small text-muted-reloo">Penjual di RELOO</div>
                            @endif
                        </div>
                    </div>
                    @if($seller && $seller->is_active)
                        @if ($conversation)
                            <a href="{{ route('conversations.show', $conversation) }}" class="btn btn-primary w-100 d-inline-flex align-items-center justify-content-center gap-2"><x-reloo-icon name="message-dots" size="17" /><span>Chat Penjual</span></a>
                        @else
                            <form method="POST" action="{{ route('orders.conversation', $order) }}" class="d-grid">
                                @csrf
                                <button type="submit" class="btn btn-primary w-100 d-inline-flex align-items-center justify-content-center gap-2"><x-reloo-icon name="message-dots" size="17" /><span>Chat Penjual</span></button>
                            </form>
                        @endif
                    @else
                        <span class="btn btn-outline-secondary w-100 disabled" style="pointer-events:none;opacity:.65;">Chat tidak tersedia</span>
                    @endif
                </div>
            </section>

            <section class="card surface-card reloo-card">
                <div class="card-body p-3">
                    <h2 class="h5 fw-bold mb-3">Pembayaran &amp; Penyerahan</h2>
                    <div class="order-detail-grid">
                        <div class="order-detail-item mb-3">
                            <div class="order-detail-label small text-muted-reloo">Metode pembayaran</div>
                            <div class="order-detail-value fw-semibold">{{ strtoupper($order->payment_method) }}</div>
                        </div>
                        <div class="order-detail-item mb-3">
                            <div class="order-detail-label small text-muted-reloo">Total pembayaran</div>
                            <div class="order-detail-value fw-bold">Rp{{ number_format($order->total, 0, ',', '.') }}</div>
                        </div>
                        <div class="order-detail-item mb-3">
                            <div class="order-detail-label small text-muted-reloo">Metode penyerahan</div>
                            <div class="order-detail-value fw-semibold">COD — tunai saat serah terima</div>
                        </div>
                        <div class="order-detail-item mb-3">
                            <div class="order-detail-label small text-muted-reloo">Titik pertemuan</div>
                            <div class="order-detail-value fw-semibold">{{ $order->meeting_point_name }}</div>
                        </div>
                        <div class="order-detail-item mb-3">
                            <div class="order-detail-label small text-muted-reloo">Lokasi</div>
                            <div class="order-detail-value">{{ $order->meeting_point_detail }}</div>
                        </div>
                        @if (filled($order->meeting_note))
                            <div class="order-detail-item mb-3">
                                <div class="order-detail-label small text-muted-reloo">Catatan pertemuan</div>
                                <div class="order-detail-value">{{ $order->meeting_note }}</div>
                            </div>
                        @endif
                    </div>
                    <div class="small text-muted-reloo mt-2">Informasi di atas adalah snapshot transaksi dan tidak berubah seiring waktu.</div>
                </div>
            </section>
        </div>
    </div>
</main>
@endsection
