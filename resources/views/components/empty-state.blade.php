@props([
    'title',
    'description' => null,
    'icon' => 'package',
])

{{-- Shared empty state: icon, title, optional description and optional action slot. --}}
<div {{ $attributes->class(['reloo-empty-state']) }}>
    <span class="reloo-empty-state__icon" aria-hidden="true">
        <x-reloo-icon :name="$icon" :size="28" />
    </span>

    <h2 class="reloo-empty-state__title">{{ $title }}</h2>

    @if ($description)
        <p class="reloo-empty-state__description">{{ $description }}</p>
    @endif

    @isset($action)
        <div class="reloo-empty-state__action">{{ $action }}</div>
    @endisset
</div>
