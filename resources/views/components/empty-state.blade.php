@props([
    'title',
    'description' => null,
    'icon' => 'package',
    'actionLabel' => null,
    'actionHref' => null,
])

{{-- Interactive empty state: contextual visual object, title, description, and clear CTA. --}}
<div {{ $attributes->class(['reloo-empty-state', 'reloo-animate-in']) }} data-reloo-tilt>
    <div class="reloo-empty-state__visual" aria-hidden="true">
        <span class="reloo-empty-state__icon">
            <x-reloo-icon :name="$icon" :size="32" />
        </span>
    </div>

    <h2 class="reloo-empty-state__title">{{ $title }}</h2>

    @if ($description)
        <p class="reloo-empty-state__description">{{ $description }}</p>
    @endif

    @isset($action)
        <div class="reloo-empty-state__action">{{ $action }}</div>
    @elseif ($actionLabel && $actionHref)
        <div class="reloo-empty-state__action">
            <a href="{{ $actionHref }}" class="btn btn-primary btn-sm px-3">{{ $actionLabel }}</a>
        </div>
    @endisset
</div>
