@extends('layouts.app')

@section('title', 'Pesan — RELOO')

@section('content')
<main class="container reloo-inbox-page py-4 py-lg-5">
    <header class="reloo-inbox-heading">
        <div>
            <span class="reloo-page-eyebrow">INBOX</span>
            <h1>Pesan</h1>
            <p>Percakapan dengan pembeli dan penjual di lingkungan kampus.</p>
        </div>
        <a href="{{ route('catalog.index') }}" class="btn btn-outline-primary reloo-inbox-search-link">
            <x-reloo-icon name="search" size="18" />
            <span>Cari Produk</span>
        </a>
    </header>

    @if($conversations->isEmpty())
        <x-empty-state
            icon="message-circle"
            title="Belum ada percakapan"
            description="Mulai percakapan dengan penjual melalui halaman detail produk."
        >
            <x-slot:action>
                <a href="{{ route('catalog.index') }}" class="btn btn-primary">
                    <x-reloo-icon name="search" size="18" />
                    Jelajahi Katalog
                </a>
            </x-slot:action>
        </x-empty-state>
    @else
        <section class="reloo-inbox-panel" aria-label="Daftar percakapan">
            @foreach($conversations as $conversation)
                @php
                    $otherParticipant = (int) $conversation->buyer_id === (int) auth()->id()
                        ? $conversation->seller
                        : $conversation->buyer;
                    $participantAvailable = $otherParticipant && $otherParticipant->is_active;
                    $unreadCount = (int) $conversation->unread_messages_count;
                    $lastMessage = $conversation->latestMessage;
                    $lastMessageDisplayTime = $lastMessage?->createdAtInDisplayTimezone();

                    if (! $lastMessage) {
                        $lastMessagePreview = 'Belum ada pesan. Mulai percakapan.';
                    } elseif (($lastMessage->type ?? 'text') === 'product_context') {
                        $lastMessagePreview = 'Produk dibagikan dalam percakapan';
                    } elseif ($lastMessage->image_path || $lastMessage->body === '[Gambar]') {
                        $lastMessagePreview = 'Mengirim gambar';
                    } else {
                        $lastMessagePreview = $lastMessage->body;
                    }
                @endphp

                <a
                    href="{{ route('conversations.show', $conversation) }}"
                    class="reloo-inbox-row {{ $unreadCount > 0 ? 'is-unread' : '' }}"
                    aria-label="Buka percakapan dengan {{ $participantAvailable ? $otherParticipant->name : 'Akun Tidak Ditemukan' }}{{ $unreadCount > 0 ? ', '.$unreadCount.' pesan belum dibaca' : '' }}"
                >
                    <span class="reloo-inbox-avatar">
                        @if($participantAvailable)
                            @include('components.user-avatar', ['user' => $otherParticipant, 'size' => 'md'])
                        @else
                            <span class="reloo-inbox-avatar-fallback"><x-reloo-icon name="user-round" size="22" /></span>
                        @endif
                    </span>

                    <span class="reloo-inbox-content">
                        <span class="reloo-inbox-row-top">
                            <span class="reloo-inbox-name">{{ $participantAvailable ? $otherParticipant->name : 'Akun Tidak Ditemukan' }}</span>
                            @if($lastMessageDisplayTime)
                                <time class="reloo-inbox-time" datetime="{{ $lastMessageDisplayTime->toIso8601String() }}">
                                    {{ $lastMessageDisplayTime->format('d/m H:i') }}
                                </time>
                            @endif
                        </span>
                        <span class="reloo-inbox-row-bottom">
                            <span class="reloo-inbox-preview">{{ $lastMessagePreview }}</span>
                            @if($unreadCount > 0)
                                <span class="reloo-inbox-unread-count" aria-label="{{ $unreadCount }} pesan belum dibaca">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
                            @endif
                        </span>
                    </span>
                </a>
            @endforeach
        </section>

        <div class="reloo-inbox-pagination">
            {{ $conversations->links('pagination::bootstrap-5') }}
        </div>
    @endif
</main>
@endsection
