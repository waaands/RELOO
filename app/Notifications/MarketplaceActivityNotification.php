<?php

namespace App\Notifications;

use App\Models\Conversation;
use App\Models\Feedback;
use App\Models\Message;
use App\Models\ModerationAppeal;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class MarketplaceActivityNotification extends Notification
{
    /**
     * @param  array<string, int|string|null>  $payload
     */
    public function __construct(private readonly array $payload) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, int|string|null> */
    public function toDatabase(object $notifiable): array
    {
        return $this->payload;
    }

    public static function forOrderActivity(
        string $activity,
        string $title,
        string $message,
        string $url,
        Order $order,
        User $actor,
    ): self {
        return new self([
            'title' => $title,
            'message' => $message,
            'activity' => $activity,
            'url' => $url,
            'order_id' => (int) $order->getKey(),
            'conversation_id' => null,
            'message_id' => null,
            'actor_id' => (int) $actor->getKey(),
            'actor_name' => $actor->name,
        ]);
    }

    public static function forChatMessage(Conversation $conversation, Message $message, User $sender): self
    {
        return new self([
            'title' => 'Pesan baru dari '.$sender->name,
            'message' => Str::limit($message->body, 160),
            'activity' => 'chat.message_received',
            'url' => route('conversations.show', $conversation),
            'order_id' => null,
            'conversation_id' => (int) $conversation->getKey(),
            'message_id' => (int) $message->getKey(),
            'actor_id' => (int) $sender->getKey(),
            'actor_name' => $sender->name,
        ]);
    }

    public static function forFeedbackHandled(Feedback $feedback, User $admin): self
    {
        return new self([
            'title' => 'Laporan Anda diperbarui',
            'message' => 'Laporan "'.$feedback->title.'" berstatus '.$feedback->status->label().'.',
            'activity' => 'feedback.handled',
            'url' => route('feedback.show', $feedback),
            'feedback_id' => (int) $feedback->getKey(),
            'actor_id' => (int) $admin->getKey(),
            'actor_name' => $admin->name,
        ]);
    }

    public static function forReportedProductAction(Feedback $feedback, Product $product, User $admin, string $action): self
    {
        $labels = [
            'activated' => 'diaktifkan kembali',
            'hidden' => 'disembunyikan dari katalog',
            'deactivated' => 'dinonaktifkan',
            'removed_from_public' => 'dihapus dari katalog publik',
        ];

        return new self([
            'title' => 'Tindak lanjut laporan produk',
            'message' => 'Produk "'.$product->title.'" '.($labels[$action] ?? 'ditindaklanjuti').' setelah laporan Anda ditinjau Admin.',
            'activity' => 'feedback.product_action',
            'url' => route('feedback.show', $feedback),
            'feedback_id' => (int) $feedback->getKey(),
            'product_id' => (int) $product->getKey(),
            'actor_id' => (int) $admin->getKey(),
            'actor_name' => $admin->name,
        ]);
    }

    public static function forProductModerated(Product $product, User $admin, string $action): self
    {
        $labels = [
            'activated' => 'diaktifkan kembali',
            'hidden' => 'disembunyikan',
            'deactivated' => 'dinonaktifkan',
            'removed_from_public' => 'dihapus dari katalog publik',
            'permanently_deleted' => 'dihapus permanen',
        ];

        return new self([
            'title' => 'Produk Anda dimoderasi',
            'message' => 'Produk "'.$product->title.'" '.($labels[$action] ?? 'dimoderasi').' oleh Admin.',
            'activity' => 'product.moderated',
            'url' => route('my-products.index'),
            'product_id' => (int) $product->getKey(),
            'actor_id' => (int) $admin->getKey(),
            'actor_name' => $admin->name,
        ]);
    }

    public static function forAppealDecision(ModerationAppeal $appeal, User $admin): self
    {
        $title = $appeal->product?->title ?? 'Produk';

        return new self([
            'title' => 'Keputusan banding moderasi',
            'message' => 'Banding untuk produk "'.$title.'" '.strtolower($appeal->status->label()).'.',
            'activity' => 'appeal.decided',
            'url' => route('my-products.index'),
            'appeal_id' => (int) $appeal->getKey(),
            'product_id' => $appeal->product_id ? (int) $appeal->product_id : null,
            'actor_id' => (int) $admin->getKey(),
            'actor_name' => $admin->name,
        ]);
    }
}
