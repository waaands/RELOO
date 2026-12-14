<?php

namespace Tests\Feature;

use App\Enums\FeedbackStatus;
use App\Enums\FeedbackType;
use App\Enums\OrderStatus;
use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Conversation;
use App\Models\Feedback;
use App\Models\MeetingPoint;
use App\Models\Message;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Notifications\MarketplaceActivityNotification;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;
use Throwable;

class DatabaseNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_checkout_notifies_only_the_seller_with_order_payload(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $product = $this->makeProduct($seller);
        $cart = $buyer->cart()->create();
        $item = $cart->items()->create(['product_id' => $product->id, 'quantity' => 1]);

        $this->actingAs($buyer)->post(route('checkout.store'), [
            'item_ids' => [$item->id],
            'meeting_point_id' => $this->makeMeetingPoint()->id,
        ])->assertRedirect(route('orders.checkout-result'));

        $order = Order::firstOrFail();
        $this->assertSame(1, $seller->notifications()->count());
        $this->assertSame(1, $buyer->notifications()->count());
        $sellerPayload = $seller->notifications()->firstOrFail()->data;
        $this->assertSame('order.created', $sellerPayload['activity']);
        $this->assertSame($order->id, $sellerPayload['order_id']);
        $this->assertSame($buyer->id, $sellerPayload['actor_id']);
        $this->assertSame(route('seller.orders.show', $order), $sellerPayload['url']);
        $this->assertSame([
            'title', 'message', 'activity', 'url', 'order_id', 'conversation_id',
            'message_id', 'actor_id', 'actor_name',
        ], array_keys($sellerPayload));

        $buyerPayload = $buyer->notifications()->firstOrFail()->data;
        $this->assertSame('order.created_by_buyer', $buyerPayload['activity']);
        $this->assertSame($order->id, $buyerPayload['order_id']);
        $this->assertSame($buyer->id, $buyerPayload['actor_id']);
        $this->assertSame(route('orders.show', $order), $buyerPayload['url']);
    }

    public function test_order_transitions_notify_the_correct_participants(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $order = $this->makeOrder($buyer, $seller);

        $this->actingAs($seller)->patch(route('seller.orders.update-status', $order), ['status' => OrderStatus::Confirmed->value])->assertRedirect();
        $this->assertHasActivity($buyer, 'order.confirmed');
        $this->assertSame(0, $seller->notifications()->count());

        $this->patch(route('seller.orders.update-status', $order), ['status' => OrderStatus::ReadyForHandover->value])->assertRedirect();
        $this->assertHasActivity($buyer, 'order.ready_for_handover');
        $this->assertSame(0, $seller->notifications()->count());

        $this->actingAs($buyer)->patch(route('orders.update-status', $order), ['status' => OrderStatus::Completed->value])->assertRedirect();
        $this->assertHasActivity($buyer, 'order.completed');
        $this->assertHasActivity($seller, 'order.completed');
    }

    public function test_seller_rejection_and_buyer_cancellation_notify_the_other_party(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $rejectedOrder = $this->makeOrder($buyer, $seller);

        $this->actingAs($seller)->patch(route('seller.orders.update-status', $rejectedOrder), ['status' => OrderStatus::Cancelled->value, 'reason' => 'Produk tidak tersedia.'])->assertRedirect();
        $this->assertHasActivity($buyer, 'order.rejected');
        $this->assertHasActivity($seller, 'order.cancelled_by_seller');

        $cancelledOrder = $this->makeOrder($buyer, $seller);
        $this->actingAs($buyer)->patch(route('orders.update-status', $cancelledOrder), ['status' => OrderStatus::Cancelled->value, 'reason' => 'Tidak jadi beli.'])->assertRedirect();
        $this->assertHasActivity($seller, 'order.cancelled_by_buyer');
        $this->assertHasActivity($buyer, 'order.cancelled_by_buyer');
    }

    public function test_admin_has_no_transaction_status_endpoint(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $order = $this->makeOrder($buyer, $seller);

        $this->assertFalse(collect(app('router')->getRoutes()->getRoutesByName())->keys()->contains('admin.transactions.update-status'));
        $this->actingAs($admin)->get(route('admin.transactions.show', $order))->assertOk();
        $this->assertSame(OrderStatus::PendingConfirmation, $order->fresh()->status);
    }

    public function test_chat_message_notifies_only_the_other_participant_and_polling_adds_none(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $conversation = Conversation::create([
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
            'product_id' => $this->makeProduct($seller)->id,
        ]);

        $this->actingAs($buyer)->post(route('conversations.messages.store', $conversation), ['body' => 'Halo, apakah masih tersedia?'])->assertRedirect();

        $message = Message::firstOrFail();
        $this->assertSame(1, $seller->notifications()->count());
        $this->assertSame(0, $buyer->notifications()->count());
        $payload = $seller->notifications()->firstOrFail()->data;
        $this->assertSame('chat.message_received', $payload['activity']);
        $this->assertSame($conversation->id, $payload['conversation_id']);
        $this->assertSame($message->id, $payload['message_id']);
        $this->assertSame($buyer->id, $payload['actor_id']);

        $this->get(route('conversations.updates', $conversation))->assertOk();
        $this->get(route('conversations.updates', $conversation))->assertOk();
        $this->assertSame(1, $seller->notifications()->count());
    }

    public function test_chat_message_and_notification_roll_back_together(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $conversation = Conversation::create([
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
            'product_id' => $this->makeProduct($seller)->id,
        ]);
        DB::statement("CREATE TRIGGER reject_test_notification BEFORE INSERT ON notifications BEGIN SELECT RAISE(ABORT, 'forced notification failure'); END");
        $this->withoutExceptionHandling();

        try {
            $this->actingAs($buyer)->post(route('conversations.messages.store', $conversation), ['body' => 'Atomicity check']);
            $this->fail('Pengiriman seharusnya gagal ketika notifikasi gagal disimpan.');
        } catch (Throwable $exception) {
            $this->assertTrue($exception instanceof QueryException || str_contains($exception::class, 'PDOException'));
        }

        $this->assertSame(0, $conversation->messages()->count());
        $this->assertSame(0, $seller->notifications()->count());
    }

    public function test_invalid_order_transition_does_not_create_notification(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $order = $this->makeOrder($buyer, $seller, OrderStatus::Completed);

        $this->actingAs($seller)->patch(route('seller.orders.update-status', $order), ['status' => OrderStatus::Cancelled->value])->assertSessionHasErrors('reason');
        $this->assertSame(0, $buyer->notifications()->count());
        $this->assertSame(0, $seller->notifications()->count());
    }

    public function test_order_status_and_stock_roll_back_when_notification_cannot_be_saved(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $order = $this->makeOrder($buyer, $seller);
        $product = $this->makeProduct($seller, stock: 0, status: ProductStatus::Inactive);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_title' => $product->title,
            'unit_price' => $product->price,
            'quantity' => 1,
            'line_total' => $product->price,
        ]);
        DB::statement("CREATE TRIGGER reject_test_order_notification BEFORE INSERT ON notifications BEGIN SELECT RAISE(ABORT, 'forced notification failure'); END");
        $this->withoutExceptionHandling();

        try {
            $this->actingAs($seller)->patch(route('seller.orders.update-status', $order), ['status' => OrderStatus::Cancelled->value, 'reason' => 'Tidak dapat diproses.']);
            $this->fail('Pembatalan seharusnya gagal ketika notifikasi gagal disimpan.');
        } catch (Throwable $exception) {
            $this->assertTrue($exception instanceof QueryException || str_contains($exception::class, 'PDOException'));
        }

        $this->assertSame(OrderStatus::PendingConfirmation, $order->fresh()->status);
        $this->assertSame(0, $product->fresh()->stock);
        $this->assertSame(0, $buyer->notifications()->count());
        $this->assertSame(0, $seller->notifications()->count());
    }

    public function test_checkout_rolls_back_order_stock_and_cart_when_notification_cannot_be_saved(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $product = $this->makeProduct($seller);
        $cart = $buyer->cart()->create();
        $item = $cart->items()->create(['product_id' => $product->id, 'quantity' => 1]);
        DB::statement("CREATE TRIGGER reject_test_checkout_notification BEFORE INSERT ON notifications BEGIN SELECT RAISE(ABORT, 'forced notification failure'); END");
        $this->withoutExceptionHandling();

        try {
            $this->actingAs($buyer)->post(route('checkout.store'), [
                'item_ids' => [$item->id],
                'meeting_point_id' => $this->makeMeetingPoint()->id,
            ]);
            $this->fail('Checkout seharusnya gagal ketika notifikasi gagal disimpan.');
        } catch (Throwable $exception) {
            $this->assertTrue($exception instanceof QueryException || str_contains($exception::class, 'PDOException'));
        }

        $this->assertSame(0, Order::count());
        $this->assertSame(0, OrderItem::count());
        $this->assertSame(2, $product->fresh()->stock);
        $this->assertSame(1, $cart->items()->count());
        $this->assertSame(0, $seller->notifications()->count());
    }

    public function test_feedback_response_notifies_only_the_reporter_with_the_feedback_destination(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $reporter = User::factory()->create();
        $otherUser = User::factory()->create();
        $feedback = $this->makeFeedback($reporter);

        $this->actingAs($admin)->patch(route('admin.feedback.update', $feedback), [
            'status' => FeedbackStatus::Resolved->value,
            'admin_response' => 'Laporan sudah kami tindak lanjuti.',
        ])->assertRedirect();

        $this->assertSame(1, $reporter->notifications()->count());
        $this->assertSame(0, $otherUser->notifications()->count());
        $payload = $reporter->notifications()->firstOrFail()->data;
        $this->assertSame('feedback.handled', $payload['activity']);
        $this->assertSame($feedback->id, $payload['feedback_id']);
        $this->assertSame($admin->id, $payload['actor_id']);
        $this->assertSame(route('feedback.show', $feedback), $payload['url']);
    }

    public function test_feedback_response_and_notification_roll_back_together(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $reporter = User::factory()->create();
        $feedback = $this->makeFeedback($reporter);
        DB::statement("CREATE TRIGGER reject_test_feedback_notification BEFORE INSERT ON notifications BEGIN SELECT RAISE(ABORT, 'forced notification failure'); END");
        $this->withoutExceptionHandling();

        try {
            $this->actingAs($admin)->patch(route('admin.feedback.update', $feedback), [
                'status' => FeedbackStatus::Resolved->value,
                'admin_response' => 'Tanggapan yang harus ikut dibatalkan.',
            ]);
            $this->fail('Penyimpanan tanggapan seharusnya gagal ketika notifikasi gagal disimpan.');
        } catch (Throwable $exception) {
            $this->assertTrue($exception instanceof QueryException || str_contains($exception::class, 'PDOException'));
        }

        $feedback->refresh();
        $this->assertSame(FeedbackStatus::Pending, $feedback->status);
        $this->assertNull($feedback->admin_response);
        $this->assertNull($feedback->handled_by);
        $this->assertSame(0, $reporter->notifications()->count());
        $this->assertDatabaseCount('feedback_handling_logs', 0);
        $this->assertDatabaseMissing('admin_activity_logs', ['action' => 'feedback.handled', 'target_id' => $feedback->id]);
    }

    public function test_notification_history_is_retained_and_actor_is_anonymized_after_account_deletion(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $deletedUser = User::factory()->create();
        $recipient = User::factory()->create();

        $recipient->notify(new MarketplaceActivityNotification($this->notificationPayload($deletedUser)));
        $deletedUser->notify(new MarketplaceActivityNotification($this->notificationPayload($recipient)));

        $incomingNotificationId = $recipient->notifications()->firstOrFail()->id;
        $retainedNotificationId = $deletedUser->notifications()->firstOrFail()->id;
        $notificationCount = DB::table('notifications')->count();

        $this->actingAs($admin)->delete(route('admin.users.destroy', $deletedUser))
            ->assertRedirect(route('admin.users.index'));

        $this->assertSame($notificationCount, DB::table('notifications')->count());
        $this->assertDatabaseHas('notifications', ['id' => $incomingNotificationId, 'notifiable_id' => $recipient->id]);
        $this->assertDatabaseHas('notifications', ['id' => $retainedNotificationId, 'notifiable_id' => $deletedUser->id]);

        $payload = $recipient->notifications()->whereKey($incomingNotificationId)->firstOrFail()->data;
        $this->assertNull($payload['actor_id']);
        $this->assertSame('Akun Tidak Ditemukan', $payload['actor_name']);
    }

    private function notificationPayload(User $actor): array
    {
        return [
            'title' => 'Aktivitas marketplace',
            'message' => 'Aktivitas dari '.$actor->name,
            'activity' => 'order.created',
            'url' => '/my/orders/1',
            'order_id' => 1,
            'conversation_id' => null,
            'message_id' => null,
            'actor_id' => (int) $actor->getKey(),
            'actor_name' => $actor->name,
        ];
    }

    private function makeFeedback(User $reporter): Feedback
    {
        return Feedback::create([
            'user_id' => $reporter->id,
            'type' => FeedbackType::Suggestion,
            'title' => 'Saran perbaikan',
            'description' => 'Deskripsi saran perbaikan aplikasi.',
            'status' => FeedbackStatus::Pending,
        ]);
    }

    private function assertHasActivity(User $recipient, string $activity): void
    {
        $this->assertTrue($recipient->notifications()->where('data->activity', $activity)->exists(), "Notification {$activity} was not created.");
    }

    private function makeMeetingPoint(): MeetingPoint
    {
        return MeetingPoint::create([
            'name' => 'Titik '.Str::upper(Str::random(8)),
            'location_detail' => 'Area kampus PCR.',
            'is_active' => true,
        ]);
    }

    private function makeOrder(User $buyer, User $seller, OrderStatus $status = OrderStatus::PendingConfirmation): Order
    {
        $point = $this->makeMeetingPoint();

        return Order::create([
            'order_number' => 'RLO-'.Str::upper(Str::random(10)),
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
            'meeting_point_id' => $point->id,
            'meeting_point_name' => $point->name,
            'meeting_point_detail' => $point->location_detail,
            'status' => $status,
            'subtotal' => 10000,
            'total' => 10000,
        ]);
    }

    private function makeProduct(User $seller, int $stock = 2, ProductStatus $status = ProductStatus::Active): Product
    {
        $suffix = Str::lower(Str::random(8));
        $category = Category::create(['name' => 'Kategori '.$suffix, 'slug' => 'kategori-'.$suffix, 'is_active' => true]);

        return Product::create([
            'user_id' => $seller->id,
            'category_id' => $category->id,
            'title' => 'Produk '.$suffix,
            'slug' => 'produk-'.$suffix,
            'description' => 'Produk untuk pengujian notifikasi.',
            'price' => 25000,
            'condition' => ProductCondition::AsIs,
            'stock' => $stock,
            'status' => $status,
        ]);
    }
}
