@props(['status', 'label' => null, 'size' => null])

@php
    $value = $status instanceof \BackedEnum ? $status->value : (string) $status;
    $caption = $label ?? (method_exists($status, 'label') ? $status->label() : ucfirst(str_replace('_', ' ', $value)));
    $color = match ($value) {
        'pending_confirmation' => 'text-bg-warning',
        'confirmed' => 'text-bg-primary',
        'ready_for_handover' => 'text-bg-primary',
        'completed', 'active', 'resolved', 'accepted' => 'text-bg-success',
        'cancelled', 'inactive', 'sold', 'rejected' => 'text-bg-secondary',
        'hidden' => 'text-bg-dark',
        'pending', 'reviewing' => 'text-bg-warning',
        default => 'text-bg-light border',
    };
@endphp

<span {{ $attributes->class(['badge rounded-pill fw-semibold px-2 py-1', $color, 'fs-6' => $size === 'lg']) }}>{{ $caption }}</span>
