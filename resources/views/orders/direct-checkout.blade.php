@extends('layouts.app')

@section('title', 'Checkout COD — RELOO')

@section('content')
@php($cover = $product->images->firstWhere('is_primary', true) ?? $product->images->first())
<main class="container reloo-checkout-page py-4 py-lg-5">
    <a href="{{ route('products.show', $product) }}" class="reloo-checkout-back"><x-reloo-icon name="arrow-left" size="17" /> Kembali ke produk</a>
    <header class="reloo-section-heading mb-4"><div><span class="reloo-page-eyebrow">CHECKOUT</span><h1>Tinjau pesanan</h1><p>Pastikan barang dan titik serah terima sudah sesuai sebelum membuat pesanan.</p></div></header>

    @if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif

    <form method="POST" action="{{ route('checkout.store') }}" class="reloo-checkout-grid">
        @csrf
        <input type="hidden" name="product_id" value="{{ $product->id }}">
        <section class="reloo-checkout-main">
            <article class="reloo-checkout-card">
                <div class="reloo-checkout-card-heading"><span class="reloo-checkout-step">01</span><div><h2>Barang yang dibeli</h2><p>Periksa detail produk dan jumlahnya.</p></div></div>
                <div class="reloo-checkout-product">
                    @if($cover)<img class="reloo-checkout-product-image" src="{{ $cover->url() }}" alt="{{ $product->title }}">@else<div class="reloo-checkout-product-image product-placeholder">RELOO</div>@endif
                    <div class="reloo-checkout-product-copy"><h3>{{ $product->title }}</h3><p>{{ $product->seller->name }} · {{ $product->category->name }}</p><span>{{ $product->condition->label() }}</span><strong>Rp{{ number_format($product->price, 0, ',', '.') }}</strong></div>
                </div>
                <div class="reloo-checkout-quantity"><label for="quantity">Jumlah barang</label><input id="quantity" name="quantity" type="number" class="form-control @error('quantity') is-invalid @enderror" min="1" max="{{ $product->stock }}" value="{{ old('quantity', 1) }}" required>@error('quantity')<div class="invalid-feedback">{{ $message }}</div>@enderror<span>Tersedia {{ number_format($product->stock, 0, ',', '.') }} item</span></div>
            </article>

            <article class="reloo-checkout-card">
                <div class="reloo-checkout-card-heading"><span class="reloo-checkout-step">02</span><div><h2>Lokasi serah terima</h2><p>RELOO saat ini menggunakan pertemuan langsung di titik kampus.</p></div></div>
                <label for="meeting-point" class="form-label fw-semibold">Pilih titik pertemuan</label>
                <select id="meeting-point" name="meeting_point_id" class="form-select @error('meeting_point_id') is-invalid @enderror" required><option value="">Pilih titik pertemuan kampus</option>@foreach($meetingPoints as $meetingPoint)<option value="{{ $meetingPoint->id }}" @selected(old('meeting_point_id') == $meetingPoint->id)>{{ $meetingPoint->name }}@if($meetingPoint->location_detail) — {{ $meetingPoint->location_detail }}@endif</option>@endforeach</select>
                @error('meeting_point_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                @if($meetingPoints->isEmpty())<p class="small text-danger mt-2 mb-0">Belum ada titik pertemuan aktif. Checkout belum dapat dilakukan.</p>@endif
            </article>

            <article class="reloo-checkout-card">
                <div class="reloo-checkout-card-heading"><span class="reloo-checkout-step">03</span><div><h2>Metode pembayaran</h2><p>Pembayaran dilakukan saat barang diserahkan.</p></div></div>
                <div class="reloo-payment-method"><span class="reloo-payment-method-icon"><x-reloo-icon name="wallet" size="21" /></span><span><strong>Cash on Delivery (COD)</strong><small>Bayar tunai langsung kepada penjual saat serah terima.</small></span><span class="reloo-payment-selected">Dipilih</span></div>
            </article>
        </section>

        <aside class="reloo-checkout-summary">
            <section class="reloo-checkout-card reloo-checkout-summary-card">
                <h2>Ringkasan belanja</h2>
                <div class="reloo-checkout-summary-row"><span>Subtotal barang</span><strong id="direct-subtotal">Rp{{ number_format($product->price, 0, ',', '.') }}</strong></div>
                <div class="reloo-checkout-summary-row"><span>Biaya layanan</span><span>Tidak dikenakan</span></div>
                <div class="reloo-checkout-summary-row"><span>Ongkos kirim</span><span>Tidak berlaku · COD</span></div>
                <div class="reloo-checkout-total"><span>Total pembayaran</span><strong id="direct-total">Rp{{ number_format($product->price, 0, ',', '.') }}</strong></div>
                <p class="reloo-checkout-note"><x-reloo-icon name="info" size="16" /> Total dibayarkan secara tunai saat serah terima. RELOO belum memproses pembayaran escrow atau pengiriman kurir.</p>
                <button class="btn btn-primary w-100 reloo-checkout-submit" type="submit" @disabled($meetingPoints->isEmpty())>Buat Pesanan</button>
                <a href="{{ route('products.show', $product) }}" class="reloo-checkout-cancel">Kembali dan periksa barang</a>
            </section>
        </aside>
    </form>
</main>
<script>
(() => {
    const quantity = document.getElementById('quantity');
    const subtotal = document.getElementById('direct-subtotal');
    const total = document.getElementById('direct-total');
    const price = {{ (int) $product->price }};
    const format = (value) => `Rp${new Intl.NumberFormat('id-ID').format(value)}`;
    const update = () => {
        const amount = price * Math.max(1, Number(quantity.value) || 1);
        subtotal.textContent = format(amount);
        total.textContent = format(amount);
    };
    quantity?.addEventListener('input', update);
    update();
})();
</script>
@endsection
