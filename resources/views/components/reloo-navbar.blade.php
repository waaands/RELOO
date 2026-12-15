@php
    $currentUser = auth()->user();
    $isMarketplaceUser = $currentUser?->role === \App\Enums\UserRole::User;
    $cartItemCount = $isMarketplaceUser ? $currentUser->cart?->items()->sum('quantity') ?? 0 : 0;
@endphp

<nav class="navbar navbar-expand-lg navbar-reloo sticky-top" aria-label="Navigasi utama">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="{{ route('home') }}" aria-label="RELOO, beranda">
            <span class="brand-mark" aria-hidden="true">R</span><span>RELOO</span>
        </a>

        <div class="reloo-desktop-categories" aria-label="Kategori fashion">
            <a href="{{ route('catalog.index') }}">Semua</a>
            <a href="{{ route('catalog.index') }}">Pria</a>
            <a href="{{ route('catalog.index') }}">Wanita</a>
            <a href="{{ route('catalog.index') }}">Vintage</a>
            <a href="{{ route('catalog.index') }}">Sepatu &amp; Tas</a>
        </div>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavigation"
            aria-controls="mainNavigation" aria-expanded="false" aria-label="Buka navigasi">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavigation">
            <div class="reloo-mobile-categories" aria-label="Kategori fashion">
                <a href="{{ route('catalog.index') }}">Semua</a>
                <a href="{{ route('catalog.index') }}">Pria</a>
                <a href="{{ route('catalog.index') }}">Wanita</a>
                <a href="{{ route('catalog.index') }}">Vintage</a>
                <a href="{{ route('catalog.index') }}">Sepatu &amp; Tas</a>
            </div>
            <form class="reloo-navbar-search" method="GET" action="{{ route('catalog.index') }}" role="search">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 4.5 4.5"/></svg>
                <label class="visually-hidden" for="reloo-global-search">Cari di RELOO</label>
                <input id="reloo-global-search" name="q" type="search" value="{{ request('q') }}" placeholder="Cari item vintage, brand, atau @seller...">
            </form>
            <div class="navbar-nav ms-auto align-items-lg-center gap-lg-1 py-3 py-lg-0 reloo-nav-track" data-reloo-nav-track>
                <span class="reloo-nav-indicator" aria-hidden="true" data-reloo-nav-indicator></span>
                @auth
                    @if ($isMarketplaceUser)
                        <a class="btn reloo-sell-button" href="{{ route('my-products.create') }}">+ Jual Barang</a>
                    @endif
                @else
                    <a class="btn reloo-sell-button" href="{{ route('login') }}">+ Jual Barang</a>
                @endauth
                <button class="btn reloo-wishlist-placeholder" type="button" disabled aria-label="Wishlist belum tersedia" title="Wishlist belum tersedia">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.8 8.8c0 5.1-8.8 10-8.8 10s-8.8-4.9-8.8-10A4.8 4.8 0 0 1 12 6.4a4.8 4.8 0 0 1 8.8 2.4Z"/></svg>
                </button>
                <a @class(['nav-link', 'active' => request()->routeIs('home')]) href="{{ route('home') }}"
                    @if (request()->routeIs('home')) aria-current="page" @endif>
                    <svg class="navbar-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1V10Z" />
                    </svg><span>Beranda</span>
                </a>
                <a @class([
                    'nav-link',
                    'active' => request()->routeIs(
                        'catalog.*',
                        'products.show',
                        'products.buy'),
                ]) href="{{ route('catalog.index') }}"
                    @if (request()->routeIs('catalog.*', 'products.show', 'products.buy')) aria-current="page" @endif>
                    <svg class="navbar-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3.5" y="3.5" width="7" height="7" rx="1.5" />
                        <rect x="13.5" y="3.5" width="7" height="7" rx="1.5" />
                        <rect x="3.5" y="13.5" width="7" height="7" rx="1.5" />
                        <rect x="13.5" y="13.5" width="7" height="7" rx="1.5" />
                    </svg><span>Katalog</span>
                </a>

                @guest
                    <a @class(['nav-link', 'active' => request()->routeIs('login')]) href="{{ route('login') }}"
                        @if (request()->routeIs('login')) aria-current="page" @endif>Masuk</a>
                    <a class="btn btn-primary btn-sm navbar-register-btn ms-lg-2" href="{{ route('register') }}">
                        Daftar
                    </a>
                @else
                    @if ($isMarketplaceUser)
                        <a @class([
                            'nav-link',
                            'active' => request()->routeIs('conversations.*'),
                        ]) href="{{ route('conversations.index') }}"
                            @if (request()->routeIs('conversations.*')) aria-current="page" @endif>
                            <svg class="navbar-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path
                                    d="M20 11.5a7.5 7.5 0 0 1-8 7.5 8.8 8.8 0 0 1-3.3-.6L4 20l1.5-4A7 7 0 0 1 4 11.5 7.5 7.5 0 0 1 12 4a7.5 7.5 0 0 1 8 7.5Z" />
                            </svg><span>Chat</span>
                        </a>
                        <a @class(['nav-link', 'active' => request()->routeIs('cart.*')]) href="{{ route('cart.index') }}"
                            aria-label="Keranjang, {{ $cartItemCount }} barang"
                            @if (request()->routeIs('cart.*')) aria-current="page" @endif>
                            <svg class="navbar-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M3 4h2l2.2 10.2a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 1.9-1.4L20 8H6" />
                                <circle cx="10" cy="20" r="1" />
                                <circle cx="17" cy="20" r="1" />
                            </svg><span>Keranjang</span>
                            @if ($cartItemCount > 0)
                                <span class="badge rounded-pill text-bg-primary">{{ $cartItemCount }}</span>
                            @endif
                        </a>
                        <div class="nav-item dropdown notification-dropdown" data-notification-menu
                            data-poll-url="{{ route('notifications.poll') }}"
                            data-read-all-url="{{ route('notifications.read-all') }}"
                            data-read-url-template="{{ route('notifications.read', ['notification' => '__notification__']) }}">
                            <button class="btn notification-toggle" type="button" data-bs-toggle="dropdown"
                                data-bs-auto-close="outside" aria-expanded="false" aria-haspopup="true"
                                aria-controls="marketplaceNotificationsMenu"
                                aria-label="Notifikasi, {{ $unreadNotificationCount }} belum dibaca"
                                data-notification-toggle>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"></path>
                                    <path d="M10 21h4"></path>
                                </svg>
                                <span class="notification-toggle-label d-lg-none">Notifikasi</span>
                                @if ($unreadNotificationCount > 0)
                                    <span class="notification-count" aria-hidden="true"
                                        data-notification-badge>{{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}</span>
                                @endif
                            </button>
                            <div class="dropdown-menu dropdown-menu-end notification-menu"
                                id="marketplaceNotificationsMenu">
                                <div
                                    class="notification-menu-heading d-flex align-items-center justify-content-between gap-2">
                                    <span>Notifikasi</span>
                                    <form method="POST" action="{{ route('notifications.read-all') }}"
                                        data-notification-action="read-all">
                                        @csrf
                                        <button type="submit"
                                            class="btn btn-link btn-sm p-0 notification-read-all">Tandai semua
                                            dibaca</button>
                                    </form>
                                </div>
                                <div class="notification-feedback" role="status" aria-live="polite" hidden
                                    data-notification-feedback></div>
                                <div class="notification-list">
                                    @forelse($navbarNotifications as $notification)
                                        <div @class(['notification-item', 'is-unread' => $notification['unread']]) data-notification-item
                                            data-unread="{{ $notification['unread'] ? 'true' : 'false' }}">
                                            <form method="POST"
                                                action="{{ route('notifications.read', $notification['id']) }}"
                                                data-notification-action="read-one"
                                                data-notification-url="{{ $notification['url'] ?? '' }}">
                                                @csrf
                                                <button type="submit" class="notification-item-button">
                                                    <span
                                                        class="notification-item-title">{{ $notification['title'] }}</span>
                                                    <span
                                                        class="notification-item-message">{{ $notification['message'] }}</span>
                                                </button>
                                            </form>
                                            <div class="notification-item-meta">
                                                <time
                                                    datetime="{{ $notification['created_at'] }}">{{ $notification['time_label'] }}</time>
                                                @if ($notification['unread'])
                                                    <span class="notification-unread-dot" aria-label="Belum dibaca"
                                                        title="Belum dibaca"></span>
                                                @endif
                                            </div>
                                        </div>
                                    @empty
                                        <p class="notification-empty" data-notification-empty>Belum ada notifikasi</p>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    @elseif ($currentUser->isAdminOperator())
                        <a class="nav-link" href="{{ route('admin.dashboard') }}">Panel Admin</a>
                    @endif

                    @if ($isMarketplaceUser)
                        <div class="nav-item dropdown profile-dropdown ms-lg-1" data-hover-dropdown>
                            <button class="btn profile-menu-toggle d-flex align-items-center gap-2 dropdown-toggle"
                                type="button" data-bs-toggle="dropdown" aria-expanded="false"
                                aria-label="Menu akun {{ $currentUser->name }}">
                                @include('components.user-avatar', [
                                    'user' => $currentUser,
                                    'size' => 'sm',
                                ])
                                <span class="d-none d-xl-inline text-start">
                                    <span class="d-block small fw-semibold lh-sm">{{ $currentUser->name }}</span>
                                    <span class="d-block text-muted-reloo profile-menu-program">Akun mahasiswa PCR</span>
                                </span>
                            </button>
                            <div class="dropdown-menu dropdown-menu-end profile-menu p-2">
                                <div class="profile-menu-heading d-flex align-items-center gap-2 px-2 py-2 mb-1">
                                    @include('components.user-avatar', [
                                        'user' => $currentUser,
                                        'size' => 'md',
                                    ])
                                    <div class="min-w-0">
                                        <div class="fw-semibold text-truncate">{{ $currentUser->name }}</div>
                                        <div class="small text-muted-reloo text-truncate">{{ $currentUser->email }}</div>
                                    </div>
                                </div>
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item" href="{{ route('profile.show') }}">Profil Saya</a>
                                <a class="dropdown-item" href="{{ route('my-products.index') }}">Produk Saya</a>
                                <a class="dropdown-item" href="{{ route('orders.index') }}">Pesanan Aktif</a>
                                <a class="dropdown-item" href="{{ route('seller.orders.index') }}">Pesanan Masuk</a>
                                <div class="dropdown-divider"></div>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button class="dropdown-item text-danger" type="submit">Keluar</button>
                                </form>
                            </div>
                        </div>
                    @endif
                @endguest
            </div>
        </div>
    </div>
</nav>
