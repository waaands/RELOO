{{-- Product context remains in the database as conversation metadata; it is intentionally not rendered as a message card. --}}
@if(($message->type ?? 'text') !== 'product_context')
    @php($ownMessage = (int) $message->sender_id === (int) $userId)
    @php($displayTime = $message->createdAtInDisplayTimezone())
    <article class="chat-message reloo-chat-message {{ $ownMessage ? 'chat-message-own' : 'chat-message-other' }}" data-message-id="{{ $message->id }}">
        <div class="chat-message-bubble reloo-chat-bubble">
            @if(! empty($message->image_path))
                <a
                    href="{{ route('conversations.messages.image', [$message->conversation_id, $message->id]) }}"
                    target="_blank"
                    rel="noopener"
                    class="reloo-chat-image-link"
                    aria-label="Buka gambar lampiran"
                >
                    <img
                        src="{{ route('conversations.messages.image', [$message->conversation_id, $message->id]) }}"
                        alt="Lampiran gambar dari {{ $message->sender?->name ?? 'Akun Tidak Ditemukan' }}"
                        class="reloo-chat-message-image"
                        loading="lazy"
                    >
                </a>
            @endif

            @if($message->body && $message->body !== '[Gambar]')
                <div class="chat-message-body reloo-chat-message-body">{{ $message->body }}</div>
            @endif

            <footer class="reloo-chat-message-meta">
                <time class="chat-message-time" datetime="{{ $displayTime->toIso8601String() }}" title="{{ $displayTime->format('d/m/Y H:i') }}">
                    {{ $displayTime->format('H:i') }}
                </time>

                @if($ownMessage)
                    <span class="message-status reloo-message-status">
                        <x-reloo-icon :name="$message->read_at ? 'check-check' : 'check'" size="14" />
                        {{ $message->read_at ? 'Dibaca' : 'Terkirim' }}
                    </span>
                @else
                    <div class="dropdown reloo-message-menu">
                        <button
                            type="button"
                            class="reloo-message-menu-toggle"
                            data-bs-toggle="dropdown"
                            data-bs-boundary="viewport"
                            aria-expanded="false"
                            aria-label="Opsi pesan"
                        >
                            <x-reloo-icon name="more-horizontal" size="17" />
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end reloo-message-dropdown">
                            <li>
                                <a
                                    class="dropdown-item"
                                    href="{{ route('conversations.messages.report.create', [$message->conversation_id, $message->id]) }}"
                                >
                                    <x-reloo-icon name="flag" size="16" />
                                    <span>Laporkan pesan</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                @endif
            </footer>
        </div>
    </article>
@endif
