@props([
    'id',
    'items',
    'sectionLabel',
    'brandRoute',
])

<aside class="offcanvas-lg offcanvas-start dashboard-sidebar" tabindex="-1" id="{{ $id }}" aria-labelledby="{{ $id }}Label">
    <div class="offcanvas-header dashboard-sidebar-mobile-header d-lg-none border-bottom">
        <a href="{{ route($brandRoute) }}" class="dashboard-brand py-2" id="{{ $id }}Label">
            <span class="brand-mark" aria-hidden="true">R</span>
            <span class="d-flex flex-column lh-1">
                <span class="fw-bold">RELOO</span>
                <span class="dashboard-brand-caption text-muted-reloo fw-semibold mt-1">{{ $sectionLabel }}</span>
            </span>
        </a>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#{{ $id }}" aria-label="Tutup menu"></button>
    </div>

    <div class="offcanvas-body d-flex flex-column p-0">
        <a href="{{ route($brandRoute) }}" class="dashboard-brand d-none d-lg-flex">
            <span class="brand-mark" aria-hidden="true">R</span>
            <span class="d-flex flex-column lh-1">
                <span class="fw-bold">RELOO</span>
                <span class="dashboard-brand-caption text-muted-reloo fw-semibold mt-1">{{ $sectionLabel }}</span>
            </span>
        </a>
        <div class="dashboard-sidebar-caption">{{ $sectionLabel }}</div>

        <nav class="dashboard-nav flex-grow-1" aria-label="Navigasi {{ $sectionLabel }}">
            @foreach ($items as $item)
                @php($activeRoutes = explode('|', $item['active']))
                <a href="{{ route($item['route']) }}" @class(['dashboard-nav-link', 'active' => request()->routeIs(...$activeRoutes)]) @if(request()->routeIs(...$activeRoutes)) aria-current="page" @endif>
                    <x-dashboard.nav-icon :name="$item['icon'] ?? 'grid'" />
                    <span class="dashboard-nav-label">{{ $item['label'] }}</span>
                </a>
            @endforeach
        </nav>

        <div class="dashboard-sidebar-footer">
            <div class="dashboard-account">
                @include('components.user-avatar', ['user' => auth()->user(), 'size' => 'sm'])
                <span class="dashboard-account-copy">
                    <span class="dashboard-account-name">{{ auth()->user()->name }}</span>
                    <span class="dashboard-account-role">{{ auth()->user()->roleLabel() }}</span>
                </span>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="mt-3">
                @csrf
                <button class="btn btn-outline-secondary btn-sm w-100 d-flex align-items-center justify-content-center gap-2" type="submit">
                    <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>
                    </svg>
                    <span>Keluar</span>
                </button>
            </form>
        </div>
    </div>
</aside>
