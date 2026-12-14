<div data-chat-updates data-last-message-id="{{ $lastMessageId }}" data-read-ids="{{ $readMessageIds->values()->toJson() }}">
    @foreach($messages as $message)
        @include('conversations._message', ['message' => $message, 'userId' => auth()->id()])
    @endforeach
</div>
