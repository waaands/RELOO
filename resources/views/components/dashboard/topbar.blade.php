@props(['sidebarId', 'context'])

<header class="dashboard-topbar">
    <div class="dashboard-topbar-inner">
        <div class="dashboard-topbar-leading">
            <button class="dashboard-menu-toggle d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#{{ $sidebarId }}" aria-controls="{{ $sidebarId }}" aria-label="Buka navigasi">
                <span></span><span></span><span></span>
            </button>
            <div class="dashboard-heading-group">
                <nav aria-label="breadcrumb" class="dashboard-context">
                    <span>RELOO Admin</span>
                    <span aria-hidden="true">/</span>
                    <span class="fw-semibold text-dark">@yield('page-heading', 'Dashboard Admin')</span>
                </nav>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2 gap-md-3">
            <span class="badge rounded-pill text-bg-light border px-3 py-2 text-muted-reloo fw-medium d-none d-sm-inline-flex align-items-center gap-1">
                {{ now()->translatedFormat('d M Y') }}
            </span>

            <div class="dropdown">
                <button class="btn btn-link text-decoration-none dashboard-topbar-account dropdown-toggle px-2 py-1 rounded-3" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    @include('components.user-avatar', ['user' => auth()->user(), 'size' => 'sm'])
                    <span class="d-none d-md-flex flex-column text-start lh-sm">
                        <span class="dashboard-topbar-name">{{ auth()->user()->name }}</span>
                        <span class="dashboard-topbar-role text-muted-reloo fw-normal">{{ $context }}</span>
                    </span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm border rounded-3 mt-2 p-2">
                    <li class="px-2 py-1 border-bottom mb-1">
                        <div class="fw-semibold small text-dark text-truncate">{{ auth()->user()->name }}</div>
                        <div class="dashboard-topbar-email text-muted-reloo text-truncate">{{ auth()->user()->email }}</div>
                    </li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="dropdown-item rounded-2 text-danger small fw-semibold">Keluar dari Admin</button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</header>
