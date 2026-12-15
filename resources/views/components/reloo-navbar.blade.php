@php
    $currentUser = auth()->user();
    $isMarketplaceUser = $currentUser?->role === \App\Enums\UserRole::User;
    $cartItemCount = $isMarketplaceUser ? $currentUser->cart?->items()->sum('quantity') ?? 0 : 0;
    $isHome = request()->routeIs('home');
@endphp

<header class="reloo-v2-header">
    <div class="w wrap">
        <div class="bar hd">
            <a href="{{ route('home') }}" class="logo" aria-label="RELOO beranda">reloo.</a>
            <span class="live"><i></i>@if($isHome)<span id="live">0</span> barang aktif di PCR @else Kampus PCR @endif</span>

            <div class="sw sb" data-reloo-search-wrap>
                <form class="search" method="GET" action="{{ route('catalog.index') }}" role="search" autocomplete="off" @unless($isHome) data-reloo-search-form @endunless>
                    <svg class="ic sb-icon" aria-hidden="true"><use href="#search"/></svg>
                    <input @if($isHome) id="q" @else id="reloo-global-search" data-reloo-search-input @endif name="q" type="search" value="{{ request('q') }}" placeholder="Cari buku, laptop, kipas, sepatu…" aria-label="Cari barang">
                    <div class="loc" title="Area COD Kampus PCR">
                        <svg class="ic" aria-hidden="true"><use href="#pin"/></svg>
                        <span>Kampus PCR</span>
                    </div>
                    <button type="submit" aria-label="Cari"><svg class="ic" aria-hidden="true"><use href="#search"/></svg></button>
                </form>
                <ul class="sug" @if($isHome) id="sug" @else id="sug" hidden data-reloo-search-dropdown @endif></ul>
            </div>

            <div class="acts hr">
                <button type="button" id="th" class="reloo-v2-icon-btn fav reloo-theme-toggle" @unless($isHome) data-reloo-theme-toggle @endunless aria-label="Aktifkan tema terang" title="Ganti tema terang atau gelap" aria-pressed="true">
                    <svg class="ic" aria-hidden="true"><use href="#i-mo"/></svg>
                </button>
                @if($isHome)
                    <button class="reloo-v2-icon-btn fav" id="favb" type="button" aria-label="Buka favorit" title="Favorit">
                        <svg class="ic" aria-hidden="true"><use href="#i-h"/></svg><b id="fc"></b>
                    </button>
                @else
                    <a class="reloo-v2-icon-btn fav" href="{{ route('catalog.index') }}" aria-label="Wishlist" title="Wishlist Saya" data-reloo-wishlist-link>
                    <svg class="ic" aria-hidden="true"><use href="#heart"/></svg>
                    <span class="reloo-v2-badge" data-reloo-wishlist-count hidden>0</span>
                    </a>
                @endif

                @guest
                    <a id="kbtn" class="lnk kb {{ request()->routeIs('catalog.index') ? 'is-active' : '' }}" href="{{ route('catalog.index') }}">Katalog</a>
                    <a class="lnk hu {{ request()->routeIs('login') ? 'is-active' : '' }}" href="{{ route('login') }}">Masuk</a>
                    <a class="reloo-v2-btn btn k jl" href="{{ route('login') }}" style="padding:9px 18px">Jual</a>
                @else
                    @if ($isMarketplaceUser)
                        <a id="kbtn" class="lnk kb" href="{{ route('catalog.index') }}">Katalog</a>
                        <a class="reloo-v2-icon-btn" href="{{ route('conversations.index') }}" aria-label="Chat penjual" title="Chat">
                            <svg class="ic" aria-hidden="true"><use href="#chat"/></svg>
                        </a>

                        <a class="reloo-v2-icon-btn" href="{{ route('cart.index') }}" aria-label="Keranjang, {{ $cartItemCount }} barang" title="Keranjang" data-reloo-cart-link>
                            <svg class="ic" aria-hidden="true"><use href="#cart"/></svg>
                            @if ($cartItemCount > 0)
                                <span class="reloo-v2-badge" data-reloo-cart-count>{{ $cartItemCount }}</span>
                            @endif
                        </a>

                        <div class="dropdown notification-dropdown" data-notification-menu
                            data-poll-url="{{ route('notifications.poll') }}"
                            data-read-all-url="{{ route('notifications.read-all') }}"
                            data-read-url-template="{{ route('notifications.read', ['notification' => '__notification__']) }}">
                            <button class="reloo-v2-icon-btn" type="button" data-bs-toggle="dropdown"
                                data-bs-auto-close="outside" aria-expanded="false" aria-haspopup="true"
                                aria-controls="marketplaceNotificationsMenu"
                                aria-label="Notifikasi, {{ $unreadNotificationCount }} belum dibaca"
                                data-notification-toggle>
                                <svg class="ic" aria-hidden="true"><use href="#bell"/></svg>
                                @if ($unreadNotificationCount > 0)
                                    <span class="notification-count" aria-hidden="true" data-notification-badge>{{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}</span>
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

                        <div class="dropdown profile-dropdown">
                            <button class="btn profile-menu-toggle d-flex align-items-center gap-2 dropdown-toggle"
                                type="button" data-bs-toggle="dropdown" aria-expanded="false"
                                aria-label="Menu akun {{ $currentUser->name }}">
                                @include('components.user-avatar', ['user' => $currentUser, 'size' => 'sm'])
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

                        <a class="reloo-v2-btn btn k jl" href="{{ route('my-products.create') }}" style="padding:9px 18px">Jual</a>
                    @elseif ($currentUser->isAdminOperator())
                        <a class="reloo-v2-btn" href="{{ route('admin.dashboard') }}" style="padding:8px 14px">Panel Admin</a>
                    @endif
                @endguest
            </div>
        </div>
    </div>
</header>
