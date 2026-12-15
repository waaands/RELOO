{{-- Quick-View Slide-Over Drawer (Intip Cepat) & Toast Container --}}
<div class="reloo-drawer-backdrop" data-reloo-drawer-backdrop aria-hidden="true"></div>

<aside class="reloo-drawer" role="dialog" aria-modal="true" aria-labelledby="relooDrawerTitle" data-reloo-drawer>
    <div class="reloo-drawer-handle d-md-none" aria-hidden="true"></div>
    <div class="reloo-drawer-header">
        <div>
            <span class="small text-secondary d-block">Intip Cepat</span>
            <h2 class="h6 fw-bold mb-0" id="relooDrawerTitle" data-drawer-title>Detail Produk</h2>
        </div>
        <button type="button" class="btn-close" data-drawer-close aria-label="Tutup panel"></button>
    </div>

    <div class="reloo-drawer-body">
        <div class="reloo-drawer-stage">
            <img src="" alt="" data-drawer-main-img>
        </div>

        <div class="reloo-drawer-thumbs" data-drawer-thumbs></div>

        <div>
            <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                <span class="badge rounded-pill" style="background: var(--reloo-green-pale); color: var(--reloo-green-dark);" data-drawer-condition></span>
                <span class="small text-secondary reloo-tabular" data-drawer-time></span>
            </div>
            <div class="fs-4 fw-extrabold reloo-tabular" style="color: var(--reloo-green);" data-drawer-price></div>
            <div class="small text-secondary mt-1">
                Penjual: <a href="{{ route('catalog.index') }}" class="fw-semibold text-decoration-none" style="color: var(--text-primary);" data-drawer-seller></a>
                <span class="ms-1" style="color: var(--color-success);" title="Penjual Terverifikasi">✓ Terverifikasi</span>
            </div>
        </div>

        <p class="small text-secondary mb-0" data-drawer-desc></p>

        {{-- Form Penawaran Harga Cepat --}}
        <form class="p-3 rounded-3 border bg-light" data-drawer-offer-form>
            <label class="form-label small fw-bold mb-2" for="relooDrawerOfferInput">Kirim Penawaran Harga (Nego Tipis)</label>
            <div class="d-flex flex-wrap gap-1 mb-2" data-drawer-offer-chips></div>
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-white">Rp</span>
                <input type="number" min="1000" step="1000" class="form-control reloo-tabular" id="relooDrawerOfferInput" placeholder="Masukkan nominal tawaran" required>
                <button type="submit" class="btn btn-primary btn-sm px-3">Kirim Tawaran</button>
            </div>
        </form>

        <div class="d-grid gap-2 mt-1">
            <a href="{{ route('catalog.index') }}" class="btn btn-primary" data-drawer-full-link>Lihat Detail &amp; Chat Penjual</a>
            <button type="button" class="btn btn-outline-primary btn-sm" data-drawer-copy-link>Salin Tautan Produk</button>
        </div>
    </div>
</aside>

<div class="reloo-toast-stack" aria-live="polite" aria-atomic="true" data-reloo-toast-stack></div>
