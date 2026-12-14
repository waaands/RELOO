@extends('layouts.app')

@section('title', 'Profil Saya — RELOO')

@section('content')
<main class="container py-4 py-lg-5">
    <div class="profile-page mx-auto">
        <x-page-header
            eyebrow="Akun"
            title="Profil Saya"
            description="Informasi akun dan pintasan aktivitas RELOO Anda."
        />

        <section class="profile-information surface-card reloo-card p-4 p-lg-5 mb-5" aria-labelledby="profile-information-title">
            <div class="row g-4 g-lg-5 align-items-start">
                <div class="col-sm-auto text-center text-sm-start">
                    @include('components.user-avatar', ['user' => $user, 'size' => 'lg'])
                </div>
                <div class="col">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-3 mb-4">
                        <div>
                            <h2 id="profile-information-title" class="h4 fw-bold mb-1">{{ $user->name }}</h2>
                            <p class="text-muted-reloo mb-0">{{ $user->roleLabel() }}</p>
                        </div>
                        <a href="{{ route('profile.edit') }}" class="btn btn-outline-primary flex-shrink-0">Edit Profil</a>
                    </div>

                    <dl class="profile-data mb-0">
                        <div class="profile-data-row"><dt>Email kampus</dt><dd>{{ $user->email }}</dd></div>
                        <div class="profile-data-row"><dt>Tanggal bergabung</dt><dd>{{ $user->created_at?->format('d/m/Y') ?? 'Belum tersedia' }}</dd></div>
                        <div class="profile-data-row"><dt>Nomor HP</dt><dd>{{ $user->phone ?: 'Belum diisi' }}</dd></div>
                        <div class="profile-data-row profile-data-row-bio"><dt>Bio</dt><dd>{{ $user->bio ?: 'Belum diisi' }}</dd></div>
                    </dl>
                </div>
            </div>
        </section>

        @if ($user->role === \App\Enums\UserRole::User)
            <section class="mb-5" aria-labelledby="profile-summary-title">
                <div class="mb-3">
                    <h2 id="profile-summary-title" class="h4 fw-bold mb-1">Ringkasan transaksi</h2>
                    <p class="text-muted-reloo mb-0">Aktivitas jual beli yang tercatat di RELOO.</p>
                </div>
                <div class="row g-3">
                    <div class="col-6 col-lg-3"><x-stat-card label="Transaksi selesai" :value="number_format($summary['completed'])" icon="check-check" tone="success" /></div>
                    <div class="col-6 col-lg-3"><x-stat-card label="Pesanan aktif" :value="number_format($summary['active'])" icon="clock" tone="warning" /></div>
                    <div class="col-6 col-lg-3"><x-stat-card label="Pembelian selesai" :value="number_format($summary['purchases'])" icon="shopping-bag" tone="primary" /></div>
                    <div class="col-6 col-lg-3"><x-stat-card label="Penjualan selesai" :value="number_format($summary['sales'])" icon="wallet" tone="info" /></div>
                </div>
            </section>

            <section aria-labelledby="profile-shortcuts-title">
                <div class="mb-3">
                    <h2 id="profile-shortcuts-title" class="h4 fw-bold mb-1">Pintasan aktivitas</h2>
                    <p class="text-muted-reloo mb-0">Akses fitur marketplace yang Anda gunakan.</p>
                </div>

                <div class="profile-shortcut-list">
                    <a class="profile-shortcut" href="{{ route('my-products.index') }}">
                        <span><span class="profile-shortcut-title">Produk Saya</span><span class="profile-shortcut-description">Lihat dan kelola barang yang Anda jual.</span></span>
                        <span class="profile-shortcut-arrow" aria-hidden="true">›</span>
                    </a>
                    <a class="profile-shortcut" href="{{ route('cart.index') }}">
                        <span><span class="profile-shortcut-title">Keranjang</span><span class="profile-shortcut-description">Periksa produk yang akan dibeli.</span></span>
                        <span class="profile-shortcut-arrow" aria-hidden="true">›</span>
                    </a>
                    <a class="profile-shortcut" href="{{ route('orders.index') }}">
                        <span><span class="profile-shortcut-title">Pesanan Saya</span><span class="profile-shortcut-description">Lihat status dan riwayat pembelian.</span></span>
                        <span class="profile-shortcut-arrow" aria-hidden="true">›</span>
                    </a>
                    <a class="profile-shortcut" href="{{ route('seller.orders.index') }}">
                        <span><span class="profile-shortcut-title">Pesanan Masuk</span><span class="profile-shortcut-description">Kelola pesanan untuk produk Anda.</span></span>
                        <span class="profile-shortcut-arrow" aria-hidden="true">›</span>
                    </a>
                    <a class="profile-shortcut" href="{{ route('conversations.index') }}">
                        <span><span class="profile-shortcut-title">Chat</span><span class="profile-shortcut-description">Hubungi pembeli atau penjual.</span></span>
                        <span class="profile-shortcut-arrow" aria-hidden="true">›</span>
                    </a>
                    <a class="profile-shortcut" href="{{ route('feedback.index') }}">
                        <span><span class="profile-shortcut-title">Laporan & Masukan</span><span class="profile-shortcut-description">Kirim saran, kritik, bug, atau laporan produk.</span></span>
                        <span class="profile-shortcut-arrow" aria-hidden="true">›</span>
                    </a>
                    <a class="profile-shortcut" href="{{ route('my-products.create') }}">
                        <span><span class="profile-shortcut-title">Jual Barang</span><span class="profile-shortcut-description">Pasang produk di marketplace RELOO.</span></span>
                        <span class="profile-shortcut-arrow" aria-hidden="true">›</span>
                    </a>
                </div>
            </section>
        @endif
    </div>
</main>
@endsection
