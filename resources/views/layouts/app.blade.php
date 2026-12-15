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
        <div class="container reloo-footer-inner">
            <div class="reloo-footer-brand">
                <a class="reloo-footer-wordmark" href="{{ route('home') }}">RELOO</a>
                <p>Beri gaya lama cerita baru. Marketplace fashion preloved kurasi komunitas mahasiswa Politeknik Caltex Riau.</p>
            </div>
            <nav class="reloo-footer-links" aria-label="Tautan kategori dan panduan">
                <a href="{{ route('catalog.index') }}">Semua Produk</a>
                <a href="{{ route('catalog.index', ['condition' => 'baru_dengan_tag']) }}">Kurasi Like New</a>
                <a href="{{ route('catalog.index', ['max_price' => 150000]) }}">Under 150K Steals</a>
                <a href="{{ route('catalog.index') }}">Panduan Jual-Beli Aman</a>
            </nav>
            <p class="reloo-footer-copyright">© {{ now()->year }} RELOO. Semua hak dilindungi.</p>
        </div>
    </footer>

    <x-quickview-drawer />
    <x-confirm-modal />
</body>
</html>
