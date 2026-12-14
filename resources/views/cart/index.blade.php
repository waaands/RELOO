@extends('layouts.app')

@section('title', 'Keranjang Belanja — RELOO')

@section('content')
<main class="container py-5">
    <x-page-header
        eyebrow="RELOO"
        title="Keranjang Belanja"
        description="Pilih barang yang ingin Anda pesan."
    >
        <x-slot:actions>
            <a href="{{ route('catalog.index') }}" class="btn btn-outline-primary">Lanjut Belanja</a>
        </x-slot:actions>
    </x-page-header>

    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

    @if($items->isEmpty())
        <x-empty-state
            icon="shopping-bag"
            title="Keranjang Anda masih kosong"
            description="Temukan barang menarik dari sesama mahasiswa PCR."
        >
            <x-slot:action>
                <a href="{{ route('catalog.index') }}" class="btn btn-primary">Mulai Berbelanja</a>
            </x-slot:action>
        </x-empty-state>
    @else
        <div class="row g-4 align-items-start">
            <div class="col-lg-8">
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" id="select-all-items" form="checkout-form">
                    <label class="form-check-label fw-semibold" for="select-all-items">Pilih semua produk yang tersedia</label>
                </div>
                <div class="d-flex flex-column gap-3">
                    @foreach($items as $item)
                        @php
                            $product = $item->product;
                            $primaryImage = $product?->images->firstWhere('is_primary', true) ?? $product?->images->first();
                            $canUpdateQuantity = $product && $product->canBePurchasedBy(auth()->user());
                            $canSelect = $canUpdateQuantity && $item->quantity <= $product->stock;
                            $unavailableReason = match (true) {
                                ! $product => 'Produk tidak lagi tersedia.',
                                $product->trashed() => 'Produk telah dihapus dari katalog.',
                                $product->user_id === auth()->id() => 'Produk milik Anda sendiri tidak dapat dibeli.',
                                $product->status->value !== 'active' => 'Produk sedang tidak aktif.',
                                $product->stock < 1 => 'Stok produk sedang habis.',
                                $item->quantity > $product->stock => 'Jumlah melebihi stok yang kini tersedia ('.$product->stock.').',
                                default => null,
                            };
                            $selected = in_array($item->id, old('item_ids', []));
                        @endphp
                        <article class="card surface-card reloo-card p-3 p-md-4">
                            <div class="row g-3 align-items-center">
                                <div class="col-4 col-sm-3 col-md-2">
                                    @if($primaryImage)
                                        <img class="cart-product-image w-100" src="{{ $primaryImage->url() }}" alt="{{ $product->title }}">
                                    @else
                                        <div class="cart-product-image product-placeholder d-flex align-items-center justify-content-center">RELOO</div>
                                    @endif
                                </div>
                                <div class="col-8 col-sm-9 col-md-10">
                                    <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
                                        <div class="min-w-0">
                                            <div class="form-check mb-2">
                                                <input class="form-check-input cart-item-checkbox" type="checkbox" name="item_ids[]" value="{{ $item->id }}" id="cart-item-{{ $item->id }}" form="checkout-form" data-price="{{ $product?->price ?? 0 }}" data-quantity="{{ $item->quantity }}" data-seller-id="{{ $product?->user_id ?? 'unavailable' }}" @checked($selected) @disabled(! $canSelect)>
                                                <label class="form-check-label small fw-semibold" for="cart-item-{{ $item->id }}">Pilih untuk checkout</label>
                                            </div>
                                            <h2 class="h5 fw-bold mb-1">
                                                {{ $product?->title ?? 'Produk tidak tersedia' }}
                                                @if($unavailableReason)<span class="badge rounded-pill text-bg-danger ms-1 align-middle" style="font-size: 0.7rem;">Tidak Tersedia</span>@endif
                                            </h2>
                                                <div class="text-muted-reloo small">Harga satuan: Rp{{ number_format($product?->price ?? 0, 0, ',', '.') }}</div>
                                                @if($product)<div class="small text-muted-reloo">Penjual: {{ $product->seller->name }}</div>@endif
                                            @if($unavailableReason)<div class="small text-danger mt-2">{{ $unavailableReason }}</div>@endif
                                        </div>
                                        <div class="text-md-end ms-md-auto">
                                            <div class="small text-muted-reloo">Subtotal</div>
                                            <div class="fw-bold text-primary">Rp{{ number_format(($product?->price ?? 0) * $item->quantity, 0, ',', '.') }}</div>
                                        </div>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center gap-3 flex-wrap mt-3">
                                        <div>
                                            <div class="small text-muted-reloo mb-1">Jumlah barang</div>
                                            <div class="d-flex align-items-center gap-2">
                                                <form method="POST" action="{{ route('cart.items.update', $item) }}">@csrf @method('PATCH')
                                                    <input type="hidden" name="quantity" value="{{ max(1, min($item->quantity - 1, $product?->stock ?? 1)) }}">
                                                    <button class="btn btn-outline-secondary btn-sm" type="submit" aria-label="Kurangi jumlah" @disabled(! $canUpdateQuantity || $item->quantity <= 1)>−</button>
                                                </form>
                                                <span class="fw-semibold text-center" style="min-width: 2rem">{{ $item->quantity }}</span>
                                                <form method="POST" action="{{ route('cart.items.update', $item) }}">@csrf @method('PATCH')
                                                    <input type="hidden" name="quantity" value="{{ $item->quantity + 1 }}">
                                                    <button class="btn btn-outline-secondary btn-sm" type="submit" aria-label="Tambah jumlah" @disabled(! $canUpdateQuantity || $item->quantity >= ($product?->stock ?? 0))>+</button>
                                                </form>
                                            </div>
                                        </div>
                                        <form method="POST" action="{{ route('cart.items.destroy', $item) }}" data-confirm="Hapus produk ini dari keranjang?">@csrf @method('DELETE')
                                            <button class="btn btn-link text-danger text-decoration-none px-0" type="submit">Hapus</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
            <div class="col-lg-4">
                <section class="card surface-card reloo-card p-4 position-sticky cart-summary">
                    <form id="checkout-form" method="POST" action="{{ route('checkout.store') }}">
                        @csrf
                        <h2 class="h5 fw-bold">Ringkasan Belanja</h2>
                        <div class="d-flex justify-content-between text-muted-reloo mt-2"><span id="selected-count">0 produk dipilih</span><span>COD</span></div>
                        <hr>
                        <div class="d-flex justify-content-between align-items-center mb-3"><span class="fw-semibold">Total pilihan</span><span id="selected-total" class="h5 fw-bold text-primary mb-0">Rp0</span></div>
                        <div class="small fw-semibold mt-3 mb-2">Lokasi serah terima</div>
                        <label for="meeting-point" class="form-label fw-semibold">Titik pertemuan kampus</label>
                        <select class="form-select @error('meeting_point_id') is-invalid @enderror" id="meeting-point" name="meeting_point_id" required>
                            <option value="">Pilih titik pertemuan kampus</option>
                            @foreach($meetingPoints as $meetingPoint)
                                <option value="{{ $meetingPoint->id }}" @selected(old('meeting_point_id') == $meetingPoint->id)>
                                    {{ $meetingPoint->name }}@if($meetingPoint->location_detail) — {{ $meetingPoint->location_detail }}@endif
                                </option>
                            @endforeach
                        </select>
                        @error('meeting_point_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        @if($meetingPoints->isEmpty())<div class="small text-danger mt-2">Belum ada titik pertemuan aktif.</div>@endif
                        <div class="small text-muted-reloo border-top pt-3 mt-3 mb-3">Metode pembayaran: <strong class="text-dark">Tunai saat serah terima (COD)</strong>. Tidak ada biaya layanan atau ongkos kirim pada alur pertemuan langsung ini.</div>
                        <p id="seller-selection-hint" class="small text-muted-reloo mb-3">Pilih produk dari satu penjual untuk setiap checkout. Checkout untuk penjual lain dilakukan terpisah.</p>
                        <p id="seller-selection-error" class="small text-danger" role="alert" hidden>Pilihan ini mencakup beberapa penjual. Hapus centang produk dari penjual lain untuk melanjutkan.</p>
                        <button id="checkout-submit" class="btn btn-primary w-100" type="submit" data-meeting-point-available="{{ $meetingPoints->isNotEmpty() ? '1' : '0' }}" @disabled($meetingPoints->isEmpty())>Buat Pesanan COD</button>
                    </form>
                </section>
            </div>
        </div>
        <script>
            (() => {
                const items = [...document.querySelectorAll('.cart-item-checkbox:not(:disabled)')];
                const selectAll = document.getElementById('select-all-items');
                const count = document.getElementById('selected-count');
                const total = document.getElementById('selected-total');
                const submit = document.getElementById('checkout-submit');
                const sellerError = document.getElementById('seller-selection-error');
                const formatPrice = (value) => new Intl.NumberFormat('id-ID').format(value);
                const updateSummary = () => {
                    const selected = items.filter((item) => item.checked);
                    const sum = selected.reduce((carry, item) => carry + Number(item.dataset.price) * Number(item.dataset.quantity), 0);
                    const sellers = new Set(selected.map((item) => item.dataset.sellerId));
                    const mixedSellers = sellers.size > 1;
                    count.textContent = `${selected.length} produk dipilih`;
                    total.textContent = `Rp${formatPrice(sum)}`;
                    selectAll.checked = items.length > 0 && selected.length === items.length;
                    selectAll.indeterminate = selected.length > 0 && selected.length < items.length;
                    sellerError.hidden = !mixedSellers;
                    submit.disabled = mixedSellers || submit.dataset.meetingPointAvailable !== '1';
                };
                items.forEach((item) => item.addEventListener('change', updateSummary));
                selectAll.addEventListener('change', () => {
                    items.forEach((item) => { item.checked = selectAll.checked; });
                    updateSummary();
                });
                updateSummary();
            })();
        </script>
    @endif
</main>
@endsection
