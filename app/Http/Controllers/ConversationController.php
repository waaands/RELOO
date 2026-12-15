<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\Product;
use App\Notifications\MarketplaceActivityNotification;
use App\Services\ConversationService;
use App\Services\MarketplaceNotificationMenu;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ConversationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $conversations = Conversation::query()->involving($user)
            ->with(['buyer', 'seller', 'product.images', 'latestMessage.sender'])
            ->withCount(['messages as unread_messages_count' => fn ($query) => $query
                ->where('sender_id', '!=', $user->getKey())->whereNull('read_at')])
            ->withMax('messages', 'created_at')
            ->orderByDesc('messages_max_created_at')->orderByDesc('id')->paginate(20);

        return view('conversations.index', compact('conversations'));
    }

    public function start(Request $request, Product $product, ConversationService $conversations): JsonResponse|RedirectResponse
    {
        $conversation = $conversations->openForProduct($request->user(), $product);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Percakapan berhasil dibuka.',
                'data' => [
                    'conversation_id' => $conversation->getKey(),
                    'url' => route('conversations.show', $conversation),
                ],
            ]);
        }

        return redirect()->route('conversations.show', $conversation);
    }

    public function show(Request $request, Conversation $conversation, MarketplaceNotificationMenu $notifications): View
    {
        $conversation = $this->participantConversation($request, $conversation);
        $this->markIncomingMessagesRead($conversation, $request);
        $notifications->markConversationChatNotificationsRead($request->user(), (int) $conversation->getKey());
        $messages = $conversation->messages()->with(['sender', 'product.images'])->orderByDesc('id')->limit(100)->get()->reverse()->values();
        $otherParticipant = (int) $conversation->buyer_id === (int) $request->user()->getKey()
            ? $conversation->seller
            : $conversation->buyer;
        [$productContexts, $selectedProductContextKey] = $this->productContexts($request, $conversation);
        $conversationList = Conversation::query()->involving($request->user())
            ->with(['buyer', 'seller', 'latestMessage.sender'])
            ->withCount(['messages as unread_messages_count' => fn ($query) => $query
                ->where('sender_id', '!=', $request->user()->getKey())->whereNull('read_at')])
            ->withMax('messages', 'created_at')
            ->orderByDesc('messages_max_created_at')->orderByDesc('id')->limit(30)->get();

        return view('conversations.show', compact('conversation', 'messages', 'otherParticipant', 'productContexts', 'selectedProductContextKey', 'conversationList'));
    }

    /**
     * Build the distinct products discussed in this room, in first-seen order.
     *
     * Sources, unioned by product_id: the earliest link stored on the
     * conversation itself (also the only link on legacy rooms opened from an
     * order) plus one product_context message per product the pair has opened
     * chat for. Products are loaded withTrashed() so a removed product still
     * renders from its snapshot instead of disappearing.
     *
     * @return array{0: list<array{key:int, product:?Product, name:string, price:mixed, image:?object, is_available:bool}>, 1: ?int}
     */
    private function productContexts(Request $request, Conversation $conversation): array
    {
        $snapshots = [];
        $order = [];

        if ($conversation->product_id !== null) {
            $order[] = (int) $conversation->product_id;
            $snapshots[(int) $conversation->product_id] = $conversation->product_name_snapshot;
        }

        $contextMessages = $conversation->productContextMessages()
            ->get(['id', 'product_id', 'product_name_snapshot']);

        foreach ($contextMessages as $contextMessage) {
            $productId = (int) $contextMessage->product_id;
            if (! array_key_exists($productId, $snapshots)) {
                $order[] = $productId;
                $snapshots[$productId] = $contextMessage->product_name_snapshot;
            } elseif (empty($snapshots[$productId]) && filled($contextMessage->product_name_snapshot)) {
                $snapshots[$productId] = $contextMessage->product_name_snapshot;
            }
        }

        if ($order === []) {
            return [[], null];
        }

        $products = Product::query()->withTrashed()->with('images')
            ->whereIn('id', $order)->get()->keyBy('id');

        $contexts = [];
        foreach ($order as $productId) {
            $product = $products->get($productId);
            $snapshotName = $snapshots[$productId] ?? null;
            $contexts[] = [
                'key' => $productId,
                'product' => $product,
                'name' => $product?->title ?? (filled($snapshotName) ? $snapshotName : 'Produk tidak tersedia'),
                'price' => $product?->price,
                'image' => $product?->images->firstWhere('is_primary', true) ?? $product?->images->first(),
                'is_available' => $product !== null && ! $product->trashed(),
            ];
        }

        $requestedKey = filter_var($request->query('context'), FILTER_VALIDATE_INT);
        $selectedKey = ($requestedKey !== false && in_array($requestedKey, $order, true))
            ? $requestedKey
            : $order[count($order) - 1];

        return [$contexts, $selectedKey];
    }

    public function storeMessage(Request $request, Conversation $conversation): JsonResponse|RedirectResponse
    {
        $conversation = $this->participantConversation($request, $conversation);
        $validated = $request->validate([
            'body' => ['nullable', 'required_without:image', 'string', 'max:2000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
        $body = trim((string) ($validated['body'] ?? ''));
        if ($body === '' && ! $request->hasFile('image')) {
            throw ValidationException::withMessages(['body' => 'Pesan atau gambar tidak boleh kosong.']);
        }

        $imagePath = $request->hasFile('image')
            ? $request->file('image')->store('chat-images', 'local')
            : null;

        $createdMessage = DB::transaction(function () use ($conversation, $request, $body, $imagePath): Message {
            $sender = $request->user();
            $attributes = [
                'sender_id' => $sender->getKey(),
                'body' => $body !== '' ? $body : '[Gambar]',
            ];
            if ($imagePath !== null && Schema::hasColumn('messages', 'image_path')) {
                $attributes['image_path'] = $imagePath;
            }
            $message = $conversation->messages()->create($attributes);
            $recipient = (int) $conversation->buyer_id === (int) $sender->getKey()
                ? $conversation->seller
                : $conversation->buyer;

            if ($recipient && $recipient->isNot($sender)) {
                $recipient->notify(MarketplaceActivityNotification::forChatMessage($conversation, $message, $sender));
            }

            return $message;
        });

        if ($request->expectsJson()) {
            $createdMessage->load('sender');

            return response()->json([
                'message' => 'Pesan berhasil dikirim.',
                'data' => [
                    'id' => $createdMessage->getKey(),
                    'html' => view('conversations._message', [
                        'message' => $createdMessage,
                        'userId' => $request->user()->getKey(),
                    ])->render(),
                ],
            ], 201);
        }

        return redirect()->route('conversations.show', $conversation)->withFragment('chat-bottom');
    }

    public function updates(Request $request, Conversation $conversation): Response
    {
        $conversation = $this->participantConversation($request, $conversation);
        $validated = $request->validate(['after' => ['nullable', 'integer', 'min:0']]);
        $afterId = (int) ($validated['after'] ?? 0);
        $this->markIncomingMessagesRead($conversation, $request);

        $messages = $conversation->messages()->with(['sender', 'product.images'])->where('id', '>', $afterId)
            ->orderBy('id')->limit(100)->get();
        $lastMessageId = (int) ($messages->last()?->getKey() ?? $afterId);
        $readMessageIds = $conversation->messages()->where('sender_id', $request->user()->getKey())
            ->whereNotNull('read_at')->orderByDesc('id')->limit(100)->pluck('id');

        return response()->view('conversations._updates', compact('messages', 'lastMessageId', 'readMessageIds'))
            ->header('Cache-Control', 'no-store, private');
    }

    public function messageImage(Request $request, Conversation $conversation, Message $message): StreamedResponse
    {
        $conversation = $this->participantConversation($request, $conversation);
        abort_unless((int) $message->conversation_id === (int) $conversation->getKey(), 404);
        abort_unless($message->image_path, 404);

        $disk = Storage::disk('local')->exists($message->image_path) ? 'local' : 'public';
        abort_unless(Storage::disk($disk)->exists($message->image_path), 404);

        return Storage::disk($disk)->response($message->image_path);
    }

    private function participantConversation(Request $request, Conversation $conversation): Conversation
    {
        $conversation = Conversation::query()->involving($request->user())->whereKey($conversation->getKey())
            ->with(['buyer', 'seller', 'product.images'])->firstOrFail();

        if ($conversation->product_name_snapshot === null && $conversation->product?->title !== null) {
            $conversation->forceFill(['product_name_snapshot' => $conversation->product->title])->save();
        }

        return $conversation;
    }

    private function markIncomingMessagesRead(Conversation $conversation, Request $request): void
    {
        $conversation->messages()->where('sender_id', '!=', $request->user()->getKey())
            ->whereNull('read_at')->update(['read_at' => now()->utc()]);
    }
}
