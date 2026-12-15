<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <title>@yield('title', 'RELOO — Marketplace Preloved')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <a class="skip-link" href="#main-content">Lewati ke konten</a>
    <x-reloo-navbar />

    <x-flash-alerts />

    <div id="main-content">
        @yield('content')
    </div>

    <footer class="reloo-footer">
        {{-- Top Trust Strip --}}
        <div class="reloo-footer-trust-strip">
            <div class="container">
                <div class="reloo-footer-trust-grid">
                    <div class="reloo-footer-trust-item">
                        <span class="reloo-footer-trust-icon" aria-hidden="true">✓</span>
                        <div>
                            <strong>Kurasi Kondisi Jujur</strong>
                            <span>Foto asli &amp; catatan minus transparan</span>
                        </div>
                    </div>
                    <div class="reloo-footer-trust-item">
                        <span class="reloo-footer-trust-icon" aria-hidden="true">🛡</span>
                        <div>
                            <strong>Transaksi Komunitas Aman</strong>
                            <span>COD langsung di titik aman Kampus PCR</span>
                        </div>
                    </div>
                    <div class="reloo-footer-trust-item">
                        <span class="reloo-footer-trust-icon" aria-hidden="true">♻</span>
                        <div>
                            <strong>Gerakan Sustainable Fashion</strong>
                            <span>Perpanjang usia pakaian berkualitas</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Main 4-Column Footer Grid --}}
        <div class="container reloo-footer-main">
            <div class="reloo-footer-grid">
                <div class="reloo-footer-brand">
                    <a class="reloo-footer-wordmark" href="{{ route('home') }}">
                        <span class="brand-mark" aria-hidden="true">R</span>
                        <span>RELOO</span>
                    </a>
                    <p class="mt-2">Beri gaya lama cerita baru. Marketplace fashion preloved kurasi komunitas mahasiswa Politeknik Caltex Riau.</p>
                    <div class="reloo-footer-socials">
                        <a href="{{ route('catalog.index') }}" class="reloo-footer-social-btn" aria-label="Instagram RELOO">IG</a>
                        <a href="{{ route('catalog.index') }}" class="reloo-footer-social-btn" aria-label="TikTok RELOO">TT</a>
                        <a href="{{ route('catalog.index') }}" class="reloo-footer-social-btn" aria-label="X RELOO">X</a>
                    </div>
                </div>

                <div>
                    <h3 class="reloo-footer-heading">Jelajahi Kategori</h3>
                    <ul class="reloo-footer-list">
                        <li><a class="hover-underline-slide" href="{{ route('catalog.index', ['q' => 'pria']) }}">Fesyen Pria</a></li>
                        <li><a class="hover-underline-slide" href="{{ route('catalog.index', ['q' => 'wanita']) }}">Fesyen Wanita</a></li>
                        <li><a class="hover-underline-slide" href="{{ route('catalog.index', ['q' => 'sneakers']) }}">Sepatu &amp; Sneakers</a></li>
                        <li><a class="hover-underline-slide" href="{{ route('catalog.index', ['q' => 'tas']) }}">Tas &amp; Aksesori</a></li>
                    </ul>
                </div>

                <div>
                    <h3 class="reloo-footer-heading">Panduan &amp; Bantuan</h3>
                    <ul class="reloo-footer-list">
                        <li><a class="hover-underline-slide" href="{{ auth()->check() ? route('my-products.create') : route('login') }}">Cara Jual Barang</a></li>
                        <li><a class="hover-underline-slide" href="{{ route('catalog.index', ['condition' => 'baru_dengan_tag']) }}">Standar Kondisi (Like New &amp; Vintage)</a></li>
                        <li><a class="hover-underline-slide" href="{{ route('catalog.index') }}">Keamanan Transaksi COD</a></li>
                        <li><a class="hover-underline-slide" href="{{ auth()->check() ? route('feedback.create') : route('login') }}">Pusat Bantuan</a></li>
                    </ul>
                </div>

                <div class="reloo-footer-cta-card">
                    <span class="reloo-footer-cta-pill">Gratis Listing</span>
                    <h3>Mulai Jualan Sekarang</h3>
                    <p>Ubah isi lemari yang jarang terpakai jadi uang saku tambahan di kampus.</p>
                    <a href="{{ auth()->check() ? route('my-products.create') : route('login') }}" class="btn btn-primary btn-sm w-100">Pasang Barang</a>
                </div>
            </div>
        </div>

        {{-- Bottom Bar --}}
        <div class="container">
            <div class="reloo-footer-bottom">
                <p class="reloo-footer-copyright mb-0">© {{ now()->year }} RELOO. Semua hak dilindungi.</p>
                <div class="reloo-footer-legal">
                    <a class="hover-underline-slide" href="{{ route('catalog.index') }}">Privasi</a>
                    <a class="hover-underline-slide" href="{{ route('catalog.index') }}">Syarat &amp; Ketentuan</a>
                    <button type="button" class="reloo-back-to-top" data-reloo-back-to-top aria-label="Kembali ke atas">
                        Kembali ke Atas &uarr;
                    </button>
                </div>
            </div>
        </div>
    </footer>

    <x-quickview-drawer />
    <x-confirm-modal />
</body>
</html>
