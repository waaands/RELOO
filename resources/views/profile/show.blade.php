@extends('layouts.app')

@section('title', 'Profil Saya — RELOO')

@section('content')
<main class="container reloo-profile-page py-4 py-lg-5">
    <header class="reloo-section-heading mb-4">
        <div><span class="reloo-page-eyebrow">AKUN</span><h1>Profil Saya</h1><p>Kelola informasi akun dan aktivitas marketplace Anda.</p></div>
    </header>

    <section class="reloo-profile-header surface-card" aria-labelledby="profile-information-title">
        <div class="reloo-profile-avatar">@include('components.user-avatar', ['user' => $user, 'size' => 'lg'])</div>
        <div class="reloo-profile-main">
            <div class="reloo-profile-heading">
                <div><h2 id="profile-information-title">{{ $user->name }}</h2><p class="reloo-profile-handle">{{ $user->email }}</p></div>
                <a href="{{ route('profile.edit') }}" class="btn btn-primary">Edit Profil</a>
            </div>
            <p class="reloo-profile-bio">{{ $user->bio ?: 'Tambahkan bio singkat agar pembeli mengenal Anda.' }}</p>
            <div class="reloo-profile-metrics">
                <span><strong>{{ number_format($summary['sales'], 0, ',', '.') }}</strong> transaksi penjualan selesai</span>
                <span><strong>{{ number_format($summary['purchases'], 0, ',', '.') }}</strong> pembelian selesai</span>
                <span><strong>{{ number_format($summary['active'], 0, ',', '.') }}</strong> pesanan berjalan</span>
            </div>
        </div>
    </section>

    <section class="reloo-profile-details surface-card mt-3">
        <div class="reloo-profile-detail"><span>Nomor HP</span><strong>{{ $user->phone ?: 'Belum diisi' }}</strong></div>
        <div class="reloo-profile-detail"><span>Tanggal bergabung</span><strong>{{ $user->created_at?->format('d/m/Y') ?? '—' }}</strong></div>
        <div class="reloo-profile-detail"><span>Peran akun</span><strong>{{ $user->roleLabel() }}</strong></div>
    </section>

    <section class="mt-5" aria-labelledby="profile-shortcuts-title">
        <div class="reloo-section-heading mb-3"><div><h2 id="profile-shortcuts-title">Ringkasan transaksi</h2><p>Akses cepat ke fitur pembelian, penjualan, dan komunikasi.</p></div></div>
        <div class="reloo-profile-shortcuts">
            <a class="reloo-profile-shortcut" href="{{ route('my-products.index') }}"><span><strong>Produk Saya</strong><small>Kelola listing dan etalase barang.</small></span><x-reloo-icon name="arrow-up-right" size="18" /></a>
            <a class="reloo-profile-shortcut" href="{{ route('seller.orders.index') }}"><span><strong>Pesanan Masuk</strong><small>Kelola pesanan dari pembeli.</small></span><x-reloo-icon name="arrow-up-right" size="18" /></a>
            <a class="reloo-profile-shortcut" href="{{ route('orders.index') }}"><span><strong>Pesanan Saya</strong><small>Lihat status dan riwayat pembelian.</small></span><x-reloo-icon name="arrow-up-right" size="18" /></a>
            <a class="reloo-profile-shortcut" href="{{ route('cart.index') }}"><span><strong>Keranjang</strong><small>Periksa barang yang akan dibeli.</small></span><x-reloo-icon name="arrow-up-right" size="18" /></a>
            <a class="reloo-profile-shortcut" href="{{ route('conversations.index') }}"><span><strong>Chat</strong><small>Hubungi pembeli dan penjual.</small></span><x-reloo-icon name="arrow-up-right" size="18" /></a>
            <a class="reloo-profile-shortcut" href="{{ route('feedback.index') }}"><span><strong>Laporan & Masukan</strong><small>Kelola laporan dan saran.</small></span><x-reloo-icon name="arrow-up-right" size="18" /></a>
            <a class="reloo-profile-shortcut" href="{{ route('my-products.create') }}"><span><strong>Jual Barang</strong><small>Pasang barang baru di RELOO.</small></span><x-reloo-icon name="arrow-up-right" size="18" /></a>
            <a class="reloo-profile-shortcut" href="{{ route('sellers.show', $user) }}"><span><strong>Lihat Etalase Publik</strong><small>Lihat tampilan toko Anda sebagai pembeli.</small></span><x-reloo-icon name="arrow-up-right" size="18" /></a>
        </div>
    </section>
</main>
@endsection
