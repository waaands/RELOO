@php
    $currentUser = auth()->user();
    $isMarketplaceUser = $currentUser?->role === \App\Enums\UserRole::User;
    $cartItemCount = $isMarketplaceUser ? $currentUser->cart?->items()->sum('quantity') ?? 0 : 0;
@endphp

<nav class="navbar navbar-expand-lg navbar-reloo sticky-top" aria-label="Navigasi utama">
    <div class="container gap-2 gap-lg-3">
        {{-- Left: RELOO Green Logo + Quick Category Dropdown --}}
        <div class="d-flex align-items-center gap-2">
            <a class="reloo-brand-logo" href="{{ route('home') }}" aria-label="RELOO, beranda">
                <span class="brand-mark" aria-hidden="true">R</span>
                <span class="reloo-brand-wordmark">RELOO</span>
            </a>

            <div class="dropdown d-none d-md-block">
                <button @class(['reloo-cat-dropdown-btn', 'is-active' => request()->routeIs('catalog.index')]) type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <span>Kategori</span>
                    <svg class="reloo-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </button>
                <div class="dropdown-menu reloo-dropdown-menu reloo-mega-dropdown p-2">
                    <div class="reloo-mega-grid">
                        <a class="dropdown-item reloo-mega-item rounded-2" href="{{ route('catalog.index') }}">
                            <span class="reloo-mega-icon"><x-category-vector type="untukmu" /></span>
                            <span>Semua Kategori</span>
                        </a>
                        <a class="dropdown-item reloo-mega-item rounded-2" href="{{ route('catalog.index', ['q' => 'pria']) }}">
                            <span class="reloo-mega-icon"><x-category-vector type="pria" /></span>
                            <span>Fesyen Pria</span>
                        </a>
                        <a class="dropdown-item reloo-mega-item rounded-2" href="{{ route('catalog.index', ['q' => 'wanita']) }}">
                            <span class="reloo-mega-icon"><x-category-vector type="wanita" /></span>
                            <span>Fesyen Wanita</span>
                        </a>
                        <a class="dropdown-item reloo-mega-item rounded-2" href="{{ route('catalog.index', ['q' => 'sneakers']) }}">
                            <span class="reloo-mega-icon"><x-category-vector type="sepatu" /></span>
                            <span>Sepatu &amp; Sneakers</span>
                        </a>
                        <a class="dropdown-item reloo-mega-item rounded-2" href="{{ route('catalog.index', ['q' => 'tas']) }}">
                            <span class="reloo-mega-icon"><x-category-vector type="tas" /></span>
                            <span>Tas &amp; Aksesori</span>
                        </a>
                        <a class="dropdown-item reloo-mega-item rounded-2" href="{{ route('catalog.index', ['condition' => 'baru_dengan_tag']) }}">
                            <span class="reloo-mega-icon"><x-category-vector type="branded" /></span>
                            <span>Like New / Baru</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex align-items-center gap-1 d-lg-none ms-auto">
            <button class="reloo-nav-icon-btn" type="button" data-reloo-mobile-search-toggle aria-expanded="false" aria-controls="relooMobileSearchBar" aria-label="Buka pencarian">
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
            </button>
            <a class="reloo-nav-icon-btn" href="{{ route('catalog.index') }}" aria-label="Wishlist" title="Wishlist Saya" data-reloo-wishlist-link>
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M20.8 8.8c0 5.1-8.8 10-8.8 10s-8.8-4.9-8.8-10A4.8 4.8 0 0 1 12 6.4a4.8 4.8 0 0 1 8.8 2.4Z"/>
                </svg>
                <span class="reloo-nav-badge" data-reloo-wishlist-count hidden>0</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavigation"
                aria-controls="mainNavigation" aria-expanded="false" aria-label="Buka navigasi">
                <span class="navbar-toggler-icon"></span>
            </button>
        </div>

        <div class="collapse navbar-collapse gap-2 gap-lg-3" id="mainNavigation">
            {{-- Center: Wide Interactive Search Bar + Live Autocomplete & History (Desktop) --}}
            <div class="reloo-search-wrap d-none d-lg-block my-2 my-lg-0 mx-lg-auto" data-reloo-search-wrap>
                <form class="reloo-nav-search-bar" method="GET" action="{{ route('catalog.index') }}" role="search" data-reloo-search-form>
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="#64748B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
                    <label class="visually-hidden" for="reloo-global-search">Cari di RELOO</label>
                    <input id="reloo-global-search" name="q" type="search" value="{{ request('q') }}" autocomplete="off" placeholder="Cari jaket vintage, sneakers, kamera, atau merek..." data-reloo-search-input>
                    <div class="dropdown d-none d-xl-inline-flex">
                        <button class="reloo-nav-search-loc" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Pilih Area COD Kampus PCR" data-reloo-location-btn>
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-6-5.3-6-10a6 6 0 1 1 12 0c0 4.7-6 10-6 10Z"/><circle cx="12" cy="11" r="2.5"/></svg>
                            <span data-reloo-location-label>Kampus PCR</span>
                            <svg class="reloo-chevron" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end reloo-dropdown-menu p-2">
                            <li class="px-2 py-1 small fw-bold text-secondary">Titik COD Kampus</li>
                            <li><button type="button" class="dropdown-item rounded-2 is-selected" data-reloo-location-option="Kampus PCR">Semua Area Kampus PCR</button></li>
                            <li><button type="button" class="dropdown-item rounded-2" data-reloo-location-option="Lobi Utama PCR">Lobi Gedung Utama PCR</button></li>
                            <li><button type="button" class="dropdown-item rounded-2" data-reloo-location-option="Gazebo & Kantin">Gazebo &amp; Kantin PCR</button></li>
                            <li><button type="button" class="dropdown-item rounded-2" data-reloo-location-option="Masjid Kampus">Masjid Kampus PCR</button></li>
                        </ul>
                    </div>
                    <button class="reloo-nav-search-submit" type="submit">Cari</button>
                </form>

                <div class="reloo-search-dropdown" hidden data-reloo-search-dropdown></div>
            </div>

            {{-- Right: Wishlist, Chat, Cart, Notifications, Profile & "Jual Barang" --}}
            <div class="navbar-nav ms-auto align-items-lg-center gap-1 py-2 py-lg-0">
                <a class="reloo-nav-icon-btn d-none d-lg-inline-grid" href="{{ route('catalog.index') }}" aria-label="Wishlist" title="Wishlist Saya" data-reloo-wishlist-link>
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M20.8 8.8c0 5.1-8.8 10-8.8 10s-8.8-4.9-8.8-10A4.8 4.8 0 0 1 12 6.4a4.8 4.8 0 0 1 8.8 2.4Z"/>
                    </svg>
                    <span class="reloo-nav-badge" data-reloo-wishlist-count hidden>0</span>
                </a>

                @guest
                    <a @class(['nav-link reloo-nav-login-link hover-underline-slide px-2', 'active' => request()->routeIs('login')]) href="{{ route('login') }}"
                        @if (request()->routeIs('login')) aria-current="page" @endif>Masuk</a>
                    <a class="btn reloo-btn-daftar btn-sm px-3" href="{{ route('register') }}">Daftar</a>
                    <a class="btn reloo-sell-button ms-lg-1" href="{{ route('login') }}">Jual Barang</a>
                @else
                    @if ($isMarketplaceUser)
                        <a class="reloo-nav-icon-btn" href="{{ route('conversations.index') }}" aria-label="Pesan / Chat" title="Chat">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M20 11.5a7.5 7.5 0 0 1-8 7.5 8.8 8.8 0 0 1-3.3-.6L4 20l1.5-4A7 7 0 0 1 4 11.5 7.5 7.5 0 0 1 12 4a7.5 7.5 0 0 1 8 7.5Z"/>
                            </svg>
                        </a>

                        <a class="reloo-nav-icon-btn" href="{{ route('cart.index') }}" aria-label="Keranjang, {{ $cartItemCount }} barang" title="Keranjang">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M3 4h2l2.2 10.2a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 1.9-1.4L20 8H6"/>
                                <circle cx="10" cy="20" r="1"/>
                                <circle cx="17" cy="20" r="1"/>
                            </svg>
                            @if ($cartItemCount > 0)
                                <span class="reloo-nav-badge reloo-nav-badge--green">{{ $cartItemCount }}</span>
                            @endif
                        </a>

                        <div class="nav-item dropdown notification-dropdown" data-notification-menu
                            data-poll-url="{{ route('notifications.poll') }}"
                            data-read-all-url="{{ route('notifications.read-all') }}"
                            data-read-url-template="{{ route('notifications.read', ['notification' => '__notification__']) }}">
                            <button class="reloo-nav-icon-btn" type="button" data-bs-toggle="dropdown"
                                data-bs-auto-close="outside" aria-expanded="false" aria-haspopup="true"
                                aria-controls="marketplaceNotificationsMenu"
                                aria-label="Notifikasi, {{ $unreadNotificationCount }} belum dibaca"
                                data-notification-toggle>
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"></path>
                                    <path d="M10 21h4"></path>
                                </svg>
                                @if ($unreadNotificationCount > 0)
                                    <span class="reloo-nav-badge reloo-nav-badge--green" aria-hidden="true"
                                        data-notification-badge>{{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}</span>
                                @endif
                            </button>
                            <div class="dropdown-menu dropdown-menu-end notification-menu" id="marketplaceNotificationsMenu">
                                <div class="notification-menu-heading d-flex align-items-center justify-content-between gap-2">
                                    <span>Notifikasi</span>
                                    <form method="POST" action="{{ route('notifications.read-all') }}" data-notification-action="read-all">
                                        @csrf
                                        <button type="submit" class="btn btn-link btn-sm p-0 notification-read-all">Tandai semua dibaca</button>
                                    </form>
                                </div>
                                <div class="notification-feedback" role="status" aria-live="polite" hidden data-notification-feedback></div>
                                <div class="notification-list">
                                    @forelse($navbarNotifications as $notification)
                                        <div @class(['notification-item', 'is-unread' => $notification['unread']]) data-notification-item
                                            data-unread="{{ $notification['unread'] ? 'true' : 'false' }}">
                                            <form method="POST" action="{{ route('notifications.read', $notification['id']) }}"
                                                data-notification-action="read-one" data-notification-url="{{ $notification['url'] ?? '' }}">
                                                @csrf
                                                <button type="submit" class="notification-item-button">
                                                    <span class="notification-item-title">{{ $notification['title'] }}</span>
                                                    <span class="notification-item-message">{{ $notification['message'] }}</span>
                                                </button>
                                            </form>
                                            <div class="notification-item-meta">
                                                <time datetime="{{ $notification['created_at'] }}">{{ $notification['time_label'] }}</time>
                                                @if ($notification['unread'])
                                                    <span class="notification-unread-dot" aria-label="Belum dibaca" title="Belum dibaca"></span>
                                                @endif
                                            </div>
                                        </div>
                                    @empty
                                        <p class="notification-empty" data-notification-empty>Belum ada notifikasi</p>
                                    @endforelse
                                </div>
                            </div>
                        </div>

                        <div class="nav-item dropdown profile-dropdown" data-hover-dropdown>
                            <button class="btn profile-menu-toggle d-flex align-items-center gap-2 dropdown-toggle"
                                type="button" data-bs-toggle="dropdown" aria-expanded="false"
                                aria-label="Menu akun {{ $currentUser->name }}">
                                @include('components.user-avatar', ['user' => $currentUser, 'size' => 'sm'])
                                <span class="d-none d-xl-inline text-start">
                                    <span class="d-block small fw-semibold lh-sm">{{ $currentUser->name }}</span>
                                </span>
                            </button>
                            <div class="dropdown-menu dropdown-menu-end profile-menu p-2">
                                <div class="profile-menu-heading d-flex align-items-center gap-2 px-2 py-2 mb-1">
                                    @include('components.user-avatar', ['user' => $currentUser, 'size' => 'md'])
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

                        <a class="btn reloo-sell-button ms-lg-1" href="{{ route('my-products.create') }}">Jual Barang</a>
                    @elseif ($currentUser->isAdminOperator())
                        <a class="btn btn-outline-primary btn-sm px-3" href="{{ route('admin.dashboard') }}">Panel Admin</a>
                    @endif
                @endguest
            </div>
        </div>

        {{-- Mobile Expandable Search Bar (< 992px) --}}
        <div class="reloo-mobile-search-panel d-lg-none w-100" id="relooMobileSearchBar" data-reloo-mobile-search-panel hidden>
            <form class="reloo-nav-search-bar mt-2" method="GET" action="{{ route('catalog.index') }}" role="search">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#64748B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
                <label class="visually-hidden" for="reloo-mobile-search">Cari di RELOO</label>
                <input id="reloo-mobile-search" name="q" type="search" value="{{ request('q') }}" autocomplete="off" placeholder="Cari jaket vintage, sneakers, atau merek..." data-reloo-mobile-search-input>
                <button class="reloo-nav-search-submit" type="submit">Cari</button>
            </form>
        </div>
    </div>
</nav>
