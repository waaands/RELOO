<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;

class MarketplaceNotificationMenu
{
    /**
     * @return array{unread_count: int, notifications: array<int, array<string, mixed>>}
     */
    public function forUser(User $user): array
    {
        $notifications = $user->notifications()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(10)
            ->get()
            ->map(fn (DatabaseNotification $notification): array => $this->present($notification))
            ->all();

        return [
            'unread_count' => $user->unreadNotifications()->count(),
            'notifications' => $notifications,
        ];
    }

    public function markConversationChatNotificationsRead(User $user, int $conversationId): int
    {
        if ($conversationId < 1) {
            return 0;
        }

        return $user->notifications()
            ->whereNull('read_at')
            ->where('data->activity', 'chat.message_received')
            ->where('data->conversation_id', $conversationId)
            ->update([
                'read_at' => now(),
                'updated_at' => now(),
            ]);
    }

    public function markUrlNotificationsRead(User $user, string $requestPath): int
    {
        $normalizedTarget = '/'.ltrim($requestPath, '/');

        $matchingIds = $user->unreadNotifications()
            ->get(['id', 'data'])
            ->filter(function (DatabaseNotification $notification) use ($normalizedTarget): bool {
                $url = $this->internalUrl($notification->data['url'] ?? null);
                if ($url === null) {
                    return false;
                }

                $path = parse_url($url, PHP_URL_PATH);

                return is_string($path) && ('/'.ltrim($path, '/')) === $normalizedTarget;
            })
            ->pluck('id')
            ->all();

        if ($matchingIds === []) {
            return 0;
        }

        return $user->unreadNotifications()
            ->whereIn('id', $matchingIds)
            ->update([
                'read_at' => now(),
                'updated_at' => now(),
            ]);
    }

    public function present(DatabaseNotification $notification): array
    {
        return [
            'id' => $notification->id,
            'title' => $this->text($notification->data['title'] ?? null, 'Notifikasi'),
            'message' => $this->text($notification->data['message'] ?? null),
            'created_at' => $notification->created_at?->toIso8601String(),
            'time_label' => $notification->created_at?->diffForHumans(),
            'unread' => $notification->read_at === null,
            'url' => $this->internalUrl($notification->data['url'] ?? null),
        ];
    }

    public function internalUrl(mixed $url): ?string
    {
        if (! is_string($url) || trim($url) === '' || preg_match('/[\x00-\x20\\\\]/', $url)) {
            return null;
        }

        if (str_starts_with($url, '/')) {
            return str_starts_with($url, '//') ? null : $url;
        }

        $parts = parse_url($url);
        if (! is_array($parts)
            || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            || empty($parts['host'])
            || isset($parts['user'])
            || isset($parts['pass'])) {
            return null;
        }

        $origin = strtolower($parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : ''));
        $configuredUrl = parse_url((string) config('app.url'));
        $configuredOrigin = is_array($configuredUrl) && isset($configuredUrl['scheme'], $configuredUrl['host'])
            ? strtolower($configuredUrl['scheme'].'://'.$configuredUrl['host'].(isset($configuredUrl['port']) ? ':'.$configuredUrl['port'] : ''))
            : null;
        $requestOrigin = strtolower(request()->getSchemeAndHttpHost());

        if (! in_array($origin, array_filter([$configuredOrigin, $requestOrigin]), true)) {
            return null;
        }

        $path = $parts['path'] ?? '/';
        if (! str_starts_with($path, '/') || str_starts_with($path, '//')) {
            return null;
        }

        return $path
            .(isset($parts['query']) ? '?'.$parts['query'] : '')
            .(isset($parts['fragment']) ? '#'.$parts['fragment'] : '');
    }

    private function text(mixed $value, string $fallback = ''): string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : $fallback;
    }
}
