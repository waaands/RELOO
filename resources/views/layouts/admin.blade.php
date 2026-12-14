<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
    <title>@yield('title', 'Dashboard Admin — RELOO')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="dashboard-body admin-shell">
    @php
        $adminMenu = [
            ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'active' => 'admin.dashboard', 'icon' => 'grid'],
            ['label' => 'Manajemen User', 'route' => 'admin.users.index', 'active' => 'admin.users.*', 'icon' => 'users'],
            ['label' => 'Manajemen Produk', 'route' => 'admin.products.index', 'active' => 'admin.products.*', 'icon' => 'box'],
            ['label' => 'Manajemen Kategori', 'route' => 'admin.categories.index', 'active' => 'admin.categories.*', 'icon' => 'tag'],
            ['label' => 'Manajemen Lokasi COD', 'route' => 'admin.meeting-points.index', 'active' => 'admin.meeting-points.*', 'icon' => 'map-pin'],
            ['label' => 'Transaksi', 'route' => 'admin.transactions.index', 'active' => 'admin.transactions.*', 'icon' => 'receipt'],
            ['label' => 'Laporan & Masukan', 'route' => 'admin.feedback.index', 'active' => 'admin.feedback.*|admin.appeals.*', 'icon' => 'flag'],
            ['label' => 'Riwayat Aktivitas', 'route' => 'admin.activity.index', 'active' => 'admin.activity.*', 'icon' => 'clock'],
        ];
    @endphp

    <a class="skip-link" href="#dashboard-content">Lewati ke konten</a>
    <div class="dashboard-shell">
        <x-dashboard.sidebar id="adminSidebar" :items="$adminMenu" section-label="ADMIN PANEL" brand-route="admin.dashboard" />

        <div class="dashboard-workspace">
            <x-dashboard.topbar sidebar-id="adminSidebar" :context="auth()->user()->roleLabel()" />
            <x-flash-alerts container-class="dashboard-flash container-fluid" />
            <div class="dashboard-content admin-page-content" id="dashboard-content">@yield('content')</div>
            <footer class="dashboard-footer">RELOO <span aria-hidden="true">·</span> Marketplace mahasiswa Politeknik Caltex Riau</footer>
        </div>
    </div>

    <x-confirm-modal />
</body>
</html>
