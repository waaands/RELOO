@props([
    'title',
    'eyebrow' => null,
    'description' => null,
])

{{-- Shared page header for marketplace (user) pages.
     Mirrors the admin page-header pattern: eyebrow, one H1, description and actions. --}}
<header {{ $attributes->class(['reloo-page-header']) }}>
    <div class="reloo-page-header__main">
        @if ($eyebrow)
            <p class="reloo-page-header__eyebrow">{{ $eyebrow }}</p>
        @endif

        <h1 class="reloo-page-header__title">{{ $title }}</h1>

        @if ($description)
            <p class="reloo-page-header__description">{{ $description }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="reloo-page-header__actions">{{ $actions }}</div>
    @endisset
</header>
