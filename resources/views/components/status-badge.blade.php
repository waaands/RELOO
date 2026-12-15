@props(['status', 'label' => null, 'size' => null])

@php
    $value = $status instanceof \BackedEnum ? $status->value : (string) $status;
    $caption = $label ?? (method_exists($status, 'label') ? $status->label() : match ($value) {
        'active' => 'Aktif',
        default => ucfirst(str_replace('_', ' ', $value)),
    });
    if ($value === 'active') {
        $caption = 'Aktif';
    }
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

<span style="display:inline-flex!important;flex:0 0 auto!important;width:auto!important;height:auto!important;min-width:0!important;min-height:0!important;aspect-ratio:auto!important;border-radius:999px!important;padding:.28rem .65rem!important;line-height:1.15!important;align-self:center!important;" {{ $attributes->class(['badge rounded-pill fw-semibold px-2 py-1', $color, 'status-badge-active' => $value === 'active', 'fs-6' => $size === 'lg']) }}>{{ $caption }}</span>
