@props([
    'title',
    'eyebrow' => null,
    'description' => null,
])

{{-- Admin page header. Shares the same structure as the marketplace page-header:
     optional eyebrow, one H1 and optional description plus an actions slot. --}}
<header class="admin-page-title">
    <div class="admin-page-title__main">
        @if ($eyebrow)
            <p class="admin-page-title__eyebrow">{{ $eyebrow }}</p>
        @endif

        <h1 class="admin-page-title__heading">{{ $title }}</h1>

        @if ($description)
            <p class="admin-page-title__description">{{ $description }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="admin-page-title__actions">{{ $actions }}</div>
    @endisset
</header>
