@php
    $nameParts = collect(preg_split('/\s+/', trim($user->name)))->filter()->take(2);
    $initials = $nameParts->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
@endphp
<span class="reloo-avatar reloo-avatar-{{ $size }}" aria-label="Foto profil {{ $user->name }}" role="img">
    @if ($user->avatar_path)
        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($user->avatar_path) }}" alt="">
    @else
        <span aria-hidden="true">{{ $initials ?: 'R' }}</span>
    @endif
</span>
