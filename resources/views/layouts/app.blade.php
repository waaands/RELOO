<!doctype html>
<html lang="id" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#2D6A4F">
    <script>
        try {
            const theme = localStorage.getItem('reloo_t');
            if (theme === 'light' || theme === 'dark') document.documentElement.dataset.theme = theme;
        } catch {}
    </script>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <title>@yield('title', 'RELOO — Thrift & Preloved Kampus PCR')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body>
    <div class="pg" id="pg"></div>
    <a class="skip" href="#main-content">Lewati ke konten</a>
    <x-reloo-svg-defs />
    <x-reloo-navbar />

    <x-flash-alerts />

    <div id="main-content">
        @yield('content')
    </div>

    <div class="w wrap">
        <footer class="reloo-v2-footer fg">
            <div>
                <a href="{{ route('home') }}" class="logo">reloo.</a>
                <p>Marketplace barang bekas untuk mahasiswa Kampus PCR. Chat langsung, ketemu di titik aman kampus.</p>
            </div>
            <div>
                <h4>Belanja</h4>
                <ul>
                    <li><a href="{{ route('catalog.index') }}">Baru dipasang</a></li>
                    <li><a href="{{ route('catalog.index', ['condition' => 'baru_dengan_tag']) }}">Kurasi Like New</a></li>
                    <li><a href="{{ route('home') }}#cod">Titik temu COD</a></li>
                </ul>
            </div>
            <div>
                <h4>Jualan</h4>
                <ul>
                    <li><a href="{{ route('home') }}#cara">Cara kerjanya</a></li>
                    <li><a href="{{ auth()->check() ? route('my-products.create') : route('login') }}">Pasang barang</a></li>
                </ul>
            </div>
            <div>
                <h4>Bantuan</h4>
                <ul>
                    <li><a href="{{ auth()->check() ? route('feedback.create') : route('login') }}">Kirim feedback</a></li>
                    @guest
                        <li><a href="{{ route('login') }}">Masuk</a></li>
                    @else
                        <li><a href="{{ route('profile.show') }}">Akun saya</a></li>
                    @endguest
                </ul>
            </div>
        </footer>
        <div class="copy fb">
            <span>© {{ now()->year }} RELOO. Dibuat untuk mahasiswa Kampus PCR.</span>
            <button type="button" class="reloo-back-to-top" data-reloo-back-to-top aria-label="Kembali ke atas">Kembali ke atas &uarr;</button>
        </div>
    </div>

    <dialog class="qv" id="qv" aria-label="Detail barang"></dialog>
    <div class="toast" id="toast" role="status" aria-live="polite"></div>
    <div class="reloo-toast-stack" aria-live="polite" aria-atomic="true" data-reloo-toast-stack></div>
    <x-confirm-modal />
</body>
</html>
