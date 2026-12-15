@extends('layouts.app')

@section('title', 'Chat '.($otherParticipant?->name ?? 'Akun Tidak Ditemukan').' — RELOO')

@section('content')
@php
    $participantAvailable = $otherParticipant && $otherParticipant->is_active;
    $visibleMessages = $messages->reject(fn ($message) => ($message->type ?? 'text') === 'product_context');
@endphp
<main class="container reloo-chat-page py-3 py-lg-4">
    <a href="{{ route('conversations.index') }}" class="reloo-chat-back-link">
        <x-reloo-icon name="arrow-left" size="18" />
        <span>Kembali ke Pesan</span>
    </a>

    <div class="reloo-chat-workspace">
        <aside class="reloo-chat-sidebar" aria-label="Daftar percakapan">
            <div class="reloo-chat-sidebar-heading"><h2>Percakapan</h2><span>{{ $conversationList->count() }}</span></div>
            <nav class="reloo-chat-sidebar-list">
                @foreach($conversationList as $listConversation)
                    @php
                        $listParticipant = (int) $listConversation->buyer_id === (int) auth()->id() ? $listConversation->seller : $listConversation->buyer;
                        $listLastMessage = $listConversation->latestMessage;
                        $listPreview = ! $listLastMessage ? 'Mulai percakapan' : (($listLastMessage->type ?? 'text') === 'product_context' ? 'Produk dibagikan' : ($listLastMessage->image_path ? 'Mengirim gambar' : $listLastMessage->body));
                    @endphp
                    <a href="{{ route('conversations.show', $listConversation) }}" class="reloo-chat-sidebar-item {{ $listConversation->is($conversation) ? 'is-active' : '' }}">
                        @if($listParticipant && $listParticipant->is_active)
                            @include('components.user-avatar', ['user' => $listParticipant, 'size' => 'md'])
                        @else
                            <span class="reloo-chat-sidebar-avatar-fallback"><x-reloo-icon name="user-round" size="20" /></span>
                        @endif
                        <span class="reloo-chat-sidebar-copy"><strong>{{ $listParticipant && $listParticipant->is_active ? $listParticipant->name : 'Akun Tidak Ditemukan' }}</strong><small>{{ \Illuminate\Support\Str::limit($listPreview, 48) }}</small></span>
                        @if((int) $listConversation->unread_messages_count > 0)<span class="reloo-chat-sidebar-unread">{{ $listConversation->unread_messages_count > 99 ? '99+' : $listConversation->unread_messages_count }}</span>@endif
                    </a>
                @endforeach
            </nav>
            <a href="{{ route('conversations.index') }}" class="reloo-chat-all-link">Lihat semua percakapan</a>
        </aside>

    <section class="reloo-chat-panel" aria-label="Ruang percakapan">
        <header class="reloo-chat-header">
            <div class="reloo-chat-identity">
                @if($participantAvailable)
                    @include('components.user-avatar', ['user' => $otherParticipant, 'size' => 'md'])
                @else
                    <span class="reloo-chat-avatar-fallback"><x-reloo-icon name="user-round" size="22" /></span>
                @endif
                <div class="reloo-chat-person-copy">
                    <h1>{{ $participantAvailable ? $otherParticipant->name : 'Akun Tidak Ditemukan' }}</h1>
                    <p>{{ $participantAvailable ? 'Mahasiswa Politeknik Caltex Riau' : 'Akun ini tidak lagi tersedia' }}</p>
                </div>
            </div>

            <div class="dropdown reloo-chat-header-menu">
                <button
                    class="reloo-icon-button"
                    type="button"
                    data-bs-toggle="dropdown"
                    data-bs-boundary="viewport"
                    aria-expanded="false"
                    aria-label="Menu percakapan"
                >
                    <x-reloo-icon name="more-horizontal" size="21" />
                </button>
                <ul class="dropdown-menu dropdown-menu-end reloo-chat-dropdown">
                    <li>
                        <a class="dropdown-item" href="{{ route('conversations.index') }}">
                            <x-reloo-icon name="arrow-left" size="17" />
                            <span>Daftar pesan</span>
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="{{ route('catalog.index') }}">
                            <x-reloo-icon name="search" size="17" />
                            <span>Cari produk</span>
                        </a>
                    </li>
                </ul>
            </div>
        </header>

        @include('conversations._product-context', ['productContexts' => $productContexts ?? [], 'selectedProductContextKey' => $selectedProductContextKey ?? null])

        <div
            id="chat-messages"
            class="chat-messages reloo-chat-messages"
            role="log"
            aria-live="polite"
            aria-relevant="additions text"
            aria-label="Riwayat pesan"
            data-poll-url="{{ route('conversations.updates', $conversation) }}"
            data-last-message-id="{{ $messages->last()?->id ?? 0 }}"
        >
            @forelse($visibleMessages as $message)
                @include('conversations._message', ['message' => $message, 'userId' => auth()->id()])
            @empty
                <div id="chat-empty-state" class="reloo-chat-empty">
                    <span><x-reloo-icon name="message-circle" size="26" /></span>
                    <p>Belum ada pesan. Mulai percakapan dengan sopan.</p>
                </div>
            @endforelse
            <div id="chat-bottom" aria-hidden="true"></div>
        </div>

        <form
            id="chat-message-form"
            method="POST"
            action="{{ route('conversations.messages.store', $conversation) }}"
            enctype="multipart/form-data"
            class="reloo-chat-composer"
        >
            @csrf
            <div class="reloo-chat-composer-row">
                <label class="reloo-icon-button reloo-chat-attach" title="Lampirkan gambar JPG, PNG, atau WEBP (maks. 2 MB)">
                    <span class="visually-hidden">Lampirkan gambar</span>
                    <x-reloo-icon name="paperclip" size="20" />
                    <input id="message-image" name="image" type="file" accept=".jpg,.jpeg,.png,.webp" class="reloo-chat-file-input" aria-label="Pilih gambar untuk dikirim">
                </label>

                <textarea
                    id="message-body"
                    name="body"
                    rows="1"
                    maxlength="2000"
                    class="form-control reloo-chat-input @error('body') is-invalid @enderror"
                    placeholder="Tulis pesan..."
                    aria-label="Tulis pesan untuk {{ $participantAvailable ? $otherParticipant->name : 'Akun Tidak Ditemukan' }}"
                >{{ old('body') }}</textarea>

                <button id="send-message-button" type="submit" class="reloo-chat-send-button" aria-label="Kirim pesan">
                    <x-reloo-icon name="send" size="19" />
                    <span>Kirim</span>
                </button>
            </div>

            <div id="chat-image-preview" class="reloo-chat-attachment-preview" hidden>
                <x-reloo-icon name="image" size="17" />
                <span class="reloo-chat-attachment-name"></span>
                <button type="button" id="remove-chat-image" class="reloo-chat-remove-attachment" aria-label="Hapus lampiran">
                    <x-reloo-icon name="x" size="16" />
                </button>
            </div>
            @error('body')<div class="reloo-chat-form-error">{{ $message }}</div>@enderror
            @error('image')<div class="reloo-chat-form-error">{{ $message }}</div>@enderror
            <p class="reloo-chat-composer-hint">Maks. 2.000 karakter · Gambar JPG, PNG, atau WEBP maks. 2 MB</p>
        </form>
    </section>
    </div>
</main>

<script>
(() => {
    const container = document.getElementById('chat-messages');
    const form = document.getElementById('chat-message-form');
    const sendButton = document.getElementById('send-message-button');
    const textarea = document.getElementById('message-body');
    const imageInput = document.getElementById('message-image');
    const imagePreview = document.getElementById('chat-image-preview');
    const imageName = imagePreview?.querySelector('.reloo-chat-attachment-name');
    const removeImageButton = document.getElementById('remove-chat-image');

    if (!container || !form || !sendButton) return;

    const contextChips = document.querySelectorAll('[data-context-key]');
    const contextPanels = document.querySelectorAll('[data-context-panel]');
    if (contextChips.length && contextPanels.length) {
        const selectContext = (key, updateUrl = true) => {
            let selected = null;
            contextChips.forEach((chip) => {
                const isSelected = chip.dataset.contextKey === String(key);
                chip.setAttribute('aria-pressed', String(isSelected));
                if (isSelected) selected = chip;
            });
            contextPanels.forEach((panel) => {
                panel.hidden = panel.dataset.contextPanel !== String(key);
            });
            selected?.scrollIntoView({ block: 'nearest', inline: 'nearest' });
            if (updateUrl) {
                const url = new URL(window.location.href);
                url.searchParams.set('context', String(key));
                window.history.replaceState(null, '', url);
            }
        };

        contextChips.forEach((chip) => {
            chip.addEventListener('click', () => selectContext(chip.dataset.contextKey));
        });
    }

    document.querySelectorAll('[data-negotiate-product]').forEach((button) => {
        button.addEventListener('click', () => {
            const productName = button.dataset.negotiateProduct || 'produk ini';
            const price = Number(button.dataset.negotiatePrice || 0);
            const formatted = new Intl.NumberFormat('id-ID').format(price);
            textarea.value = `Halo, saya tertarik dengan ${productName}. Apakah harga masih bisa dinegosiasikan? Harga saat ini Rp${formatted}. Penawaran saya: Rp`;
            textarea.focus();
            textarea.setSelectionRange(textarea.value.length, textarea.value.length);
            updateTextareaHeight();
        });
    });

    const messageUrl = container.dataset.pollUrl;
    let lastMessageId = Number(container.dataset.lastMessageId || 0);
    let polling = false;

    const scrollToBottom = () => {
        container.scrollTop = container.scrollHeight;
    };

    const updateReadStates = (ids) => {
        ids.forEach((id) => {
            const status = container.querySelector(`[data-message-id="${id}"] .message-status`);
            if (status) status.textContent = 'Dibaca';
        });
    };

    const poll = async () => {
        if (polling || document.visibilityState !== 'visible') return;
        polling = true;
        const wasNearBottom = container.scrollHeight - container.scrollTop - container.clientHeight < 120;

        try {
            const response = await fetch(`${messageUrl}?after=${lastMessageId}`, {
                headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            if (!response.ok) return;

            const fragment = document.createElement('div');
            fragment.innerHTML = await response.text();
            const payload = fragment.querySelector('[data-chat-updates]');
            if (!payload) return;

            updateReadStates(JSON.parse(payload.dataset.readIds || '[]'));

            let addedVisibleMessage = false;
            payload.querySelectorAll('.chat-message').forEach((message) => {
                if (!container.querySelector(`[data-message-id="${message.dataset.messageId}"]`)) {
                    document.getElementById('chat-empty-state')?.remove();
                    container.insertBefore(message, document.getElementById('chat-bottom'));
                    addedVisibleMessage = true;
                }
            });

            // Product-context rows remain stored in the database but are intentionally not rendered as chat cards.
            lastMessageId = Math.max(lastMessageId, Number(payload.dataset.lastMessageId || lastMessageId));
            container.dataset.lastMessageId = String(lastMessageId);

            if (addedVisibleMessage && wasNearBottom) scrollToBottom();
        } catch (error) {
            // A temporary network failure is retried on the next polling cycle.
        } finally {
            polling = false;
        }
    };

    const updateTextareaHeight = () => {
        textarea.style.height = 'auto';
        textarea.style.height = `${Math.min(textarea.scrollHeight, 144)}px`;
    };

    imageInput?.addEventListener('change', () => {
        const file = imageInput.files?.[0];
        if (!file) {
            imagePreview.hidden = true;
            imageName.textContent = '';
            return;
        }
        imageName.textContent = file.name;
        imagePreview.hidden = false;
    });

    removeImageButton?.addEventListener('click', () => {
        imageInput.value = '';
        imagePreview.hidden = true;
        imageName.textContent = '';
        imageInput.focus();
    });

    textarea?.addEventListener('input', updateTextareaHeight);
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        sendButton.disabled = true;
        const label = sendButton.querySelector('span');
        if (label) label.textContent = 'Mengirim';
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            const result = await response.json();
            if (!response.ok) {
                throw new Error(Object.values(result.errors || {}).flat()[0] || result.message || 'Pesan gagal dikirim.');
            }
            const fragment = document.createElement('div');
            fragment.innerHTML = result.data.html;
            const message = fragment.firstElementChild;
            if (message) {
                document.getElementById('chat-empty-state')?.remove();
                container.insertBefore(message, document.getElementById('chat-bottom'));
                lastMessageId = Math.max(lastMessageId, Number(result.data.id));
                container.dataset.lastMessageId = String(lastMessageId);
            }
            textarea.value = '';
            if (imageInput) imageInput.value = '';
            imagePreview.hidden = true;
            if (imageName) imageName.textContent = '';
            updateTextareaHeight();
            scrollToBottom();
        } catch (error) {
            const toast = document.querySelector('#toast');
            if (toast) {
                toast.textContent = error.message || 'Pesan gagal dikirim.';
                toast.classList.add('on');
                window.setTimeout(() => toast.classList.remove('on'), 2400);
            }
        } finally {
            sendButton.disabled = false;
            if (label) label.textContent = 'Kirim';
        }
    });

    scrollToBottom();
    updateTextareaHeight();
    window.setInterval(poll, 5000);
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') poll();
    });
})();
</script>
@endsection
