@props([
    'label',
    'value',
    'hint' => null,
    'icon' => null,
    'tone' => 'primary',
])

{{-- Shared statistic card for user and admin surfaces.
     It only renders values supplied by the caller; it never computes statistics. --}}
<div {{ $attributes->class(['reloo-stat-card', 'reloo-stat-card--' . $tone]) }}>
    @if ($icon)
        <span class="reloo-stat-card__icon" aria-hidden="true">
            <x-reloo-icon :name="$icon" :size="20" />
        </span>
    @endif

    <span class="reloo-stat-card__label">{{ $label }}</span>
    <span class="reloo-stat-card__value">{{ $value }}</span>

    @if ($hint)
        <span class="reloo-stat-card__hint">{{ $hint }}</span>
    @endif
</div>
