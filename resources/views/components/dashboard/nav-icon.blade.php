@props(['name'])

<svg {{ $attributes->class('dashboard-nav-icon') }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    @switch($name)
        @case('grid')
            <rect x="3.5" y="3.5" width="7" height="7" rx="1.5" /><rect x="13.5" y="3.5" width="7" height="7" rx="1.5" /><rect x="3.5" y="13.5" width="7" height="7" rx="1.5" /><rect x="13.5" y="13.5" width="7" height="7" rx="1.5" />
            @break
        @case('user')
            <circle cx="12" cy="8" r="3.5" /><path d="M5 20c.5-3.2 3.2-5 7-5s6.5 1.8 7 5" />
            @break
        @case('users')
            <circle cx="9" cy="8" r="3" /><path d="M3.5 19c.4-2.7 2.4-4.2 5.5-4.2 1 0 1.9.2 2.7.5" /><path d="M16 11a3 3 0 1 0-1.2-5.7M15 15c3.1 0 5.1 1.5 5.5 4" />
            @break
        @case('box')
            <path d="m12 3 8 4.5v9L12 21l-8-4.5v-9L12 3Z" /><path d="m4.5 7.8 7.5 4.3 7.5-4.3M12 12v8.5" />
            @break
        @case('tag')
            <path d="M20 13 13 20l-9-9V4h7l9 9Z" /><circle cx="8" cy="8" r="1" />
            @break
        @case('book')
            <path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21V5.5Z" /><path d="M4 17.5A2.5 2.5 0 0 1 6.5 15H20" />
            @break
        @case('receipt')
            <path d="M6 3.5h12v17l-3-1.8-3 1.8-3-1.8-3 1.8v-17Z" /><path d="M9 8h6M9 12h6M9 16h3" />
            @break
        @case('activity')
            <path d="M3 12h4l2.2-6 4.1 12 2.2-6H21" />
            @break
        @case('map-pin')
            <path d="M12 21s-6-5.3-6-10a6 6 0 1 1 12 0c0 4.7-6 10-6 10Z" /><circle cx="12" cy="11" r="2.2" />
            @break
        @case('flag')
            <path d="M5 21V4m0 0h11l-1.5 4L16 12H5" />
            @break
        @case('clock')
            <circle cx="12" cy="12" r="8.5" /><path d="M12 7.5V12l3 2" />
            @break
        @case('cart')
            <path d="M3 4h2l2.2 10.2a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 1.9-1.4L20 8H6" /><circle cx="10" cy="20" r="1" /><circle cx="17" cy="20" r="1" />
            @break
        @case('chat')
            <path d="M20 11.5a7.5 7.5 0 0 1-8 7.5 8.8 8.8 0 0 1-3.3-.6L4 20l1.5-4A7 7 0 0 1 4 11.5 7.5 7.5 0 0 1 12 4a7.5 7.5 0 0 1 8 7.5Z" /><path d="M8.5 12h.1M12 12h.1M15.5 12h.1" />
            @break
        @default
            <circle cx="12" cy="12" r="8" />
    @endswitch
</svg>
