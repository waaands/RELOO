<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Services\MarketplaceNotificationMenu;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function poll(Request $request, MarketplaceNotificationMenu $menu): JsonResponse
    {
        return response()->json($menu->forUser($request->user()))
            ->header('Cache-Control', 'private, no-store, max-age=0');
    }

    public function read(Request $request, string $notification, MarketplaceNotificationMenu $menu): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $item = $user->notifications()->whereKey($notification)->firstOrFail();

        if ($item->read_at === null) {
            $item->markAsRead();
        }

        $navigateTo = $menu->internalUrl($item->data['url'] ?? null);
        if (($item->data['activity'] ?? null) === 'chat.message_received') {
            $conversationId = filter_var($item->data['conversation_id'] ?? null, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1],
            ]);
            $conversation = $conversationId
                ? Conversation::query()->involving($user)->whereKey($conversationId)->first()
                : null;

            if ($conversation && parse_url((string) $navigateTo, PHP_URL_PATH) === route('conversations.show', $conversation, false)) {
                $menu->markConversationChatNotificationsRead($user, (int) $conversation->getKey());
            }
        }

        if ($request->expectsJson()) {
            return response()->json([
                ...$menu->forUser($user),
                'navigate_to' => $navigateTo,
            ])->header('Cache-Control', 'private, no-store, max-age=0');
        }

        $returnTo = $menu->internalUrl($request->headers->get('referer'));

        return redirect()->to($navigateTo ?? $returnTo ?? route('home'));
    }

    public function readAll(Request $request, MarketplaceNotificationMenu $menu): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $user->unreadNotifications()->update([
            'read_at' => now(),
            'updated_at' => now(),
        ]);

        if ($request->expectsJson()) {
            return response()->json($menu->forUser($user))
                ->header('Cache-Control', 'private, no-store, max-age=0');
        }

        $returnTo = $menu->internalUrl($request->headers->get('referer'));

        return redirect()->to($returnTo ?? route('home'));
    }
}
