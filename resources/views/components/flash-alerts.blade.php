@props(['containerClass' => 'container pt-4'])

@php
    $flashTypes = [
        'success' => ['class' => 'alert-success', 'label' => 'Berhasil'],
        'error' => ['class' => 'alert-danger', 'label' => 'Terjadi kesalahan'],
        'warning' => ['class' => 'alert-warning', 'label' => 'Perhatian'],
        'info' => ['class' => 'alert-info', 'label' => 'Informasi'],
    ];

    $flashMessages = collect($flashTypes)
        ->map(fn (array $type, string $key): array => [
            'key' => $key,
            'message' => session()->get($key),
            ...$type,
        ])
        ->filter(fn (array $flash): bool => is_string($flash['message']) && trim($flash['message']) !== '');
@endphp

@if ($flashMessages->isNotEmpty())
    <div class="{{ $containerClass }} flash-alert-region" aria-live="polite" aria-label="Notifikasi">
        @foreach ($flashMessages as $flash)
            <div class="alert {{ $flash['class'] }} alert-dismissible fade show flash-alert mb-0" data-flash-alert data-auto-dismiss="4000" data-flash-type="{{ $flash['key'] }}" role="alert">
                <span class="visually-hidden">{{ $flash['label'] }}:</span> {{ $flash['message'] }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endforeach
    </div>
@endif
