<?php

namespace Tests\Feature;

use App\Enums\FeedbackStatus;
use App\Enums\FeedbackType;
use App\Enums\OrderStatus;
use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use App\Enums\UserRole;
use App\Models\AccountDeletionFileCleanup;
use App\Models\Category;
use App\Models\Conversation;
use App\Models\Feedback;
use App\Models\MeetingPoint;
use App\Models\Message;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use App\Services\AccountDeletionService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use LogicException;
use Tests\TestCase;
use Throwable;

class AccountDeletionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
    }

    public function test_deleting_a_buyer_restores_reserved_stock_once_and_retains_history(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $target = User::factory()->create(['role' => UserRole::User]);
        $seller = User::factory()->create(['role' => UserRole::User]);
        $product = $this->makeProduct($seller, stock: 3);

        Storage::disk('public')->put('avatars/buyer.jpg', 'avatar');
        $target->update(['avatar_path' => 'avatars/buyer.jpg']);

        $pendingOrder = $this->makeOrder($target, $seller, OrderStatus::PendingConfirmation);
        OrderItem::create([
            'order_id' => $pendingOrder->id,
            'product_id' => $product->id,
            'product_title' => $product->title,
            'unit_price' => $product->price,
            'quantity' => 2,
            'line_total' => $product->price * 2,
        ]);

        $completedOrder = $this->makeOrder($target, $seller, OrderStatus::Completed);
        $cancelledOrder = $this->makeOrder($target, $seller, OrderStatus::Cancelled);

        $conversation = Conversation::create([
            'buyer_id' => $target->id,
            'seller_id' => $seller->id,
            'product_id' => $product->id,
            'product_name_snapshot' => $product->title,
        ]);
        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $target->id,
            'body' => 'Pesan yang harus tetap tersimpan.',
            'image_path' => 'chat-images/bukti.jpg',
        ]);
        Storage::disk('local')->put('chat-images/bukti.jpg', 'chat-image');

        $cart = $target->cart()->create();
        $cart->items()->create(['product_id' => $product->id, 'quantity' => 1]);

        DB::table('sessions')->insert([
            'id' => 'session-target',
            'user_id' => $target->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => 'payload',
            'last_activity' => time(),
        ]);

        $feedback = Feedback::create([
            'user_id' => $target->id,
            'type' => FeedbackType::Suggestion,
            'title' => 'Saran yang tetap tersimpan',
            'description' => 'Deskripsi saran yang tetap tersimpan.',
            'status' => FeedbackStatus::Pending,
        ]);

        DB::table('notifications')->insert([
            [
                'id' => (string) Str::uuid(),
                'type' => 'test',
                'notifiable_type' => User::class,
                'notifiable_id' => $target->id,
                'data' => json_encode(['title' => 'Notifikasi target']),
                'read_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => (string) Str::uuid(),
                'type' => 'test',
                'notifiable_type' => User::class,
                'notifiable_id' => $seller->id,
                'data' => json_encode(['title' => 'Notifikasi pihak lain']),
                'read_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        app(AccountDeletionService::class)->delete($admin, $target);

        $target->refresh();
        $this->assertSame('Akun Tidak Ditemukan', $target->name);
        $this->assertFalse($target->is_active);
        $this->assertNotNull($target->anonymized_at);
        $this->assertNull($target->avatar_path);
        $this->assertNull($target->phone);
        $this->assertDatabaseMissing('orders', ['id' => $pendingOrder->id]);
        $this->assertDatabaseHas('orders', ['id' => $completedOrder->id, 'status' => OrderStatus::Completed->value]);
        $this->assertDatabaseHas('orders', ['id' => $cancelledOrder->id, 'status' => OrderStatus::Cancelled->value]);
        $this->assertSame(5, $product->fresh()->stock);
        $this->assertDatabaseMissing('carts', ['user_id' => $target->id]);
        $this->assertDatabaseHas('conversations', ['id' => $conversation->id]);
        $this->assertDatabaseHas('messages', ['id' => $message->id]);
        Storage::disk('local')->assertExists('chat-images/bukti.jpg');
        $this->assertDatabaseHas('feedbacks', ['id' => $feedback->id]);
        $this->assertSame(2, DB::table('notifications')->count());
        $this->assertDatabaseMissing('sessions', ['id' => 'session-target']);
        $this->assertDatabaseHas('admin_activity_logs', [
            'action' => 'user.anonymized',
            'target_id' => $target->id,
        ]);
        Storage::disk('public')->assertMissing('avatars/buyer.jpg');

        try {
            app(AccountDeletionService::class)->delete($admin, $target);
            $this->fail('Akun yang sudah dianonimkan tidak boleh diproses dua kali.');
        } catch (LogicException) {
            $this->assertSame(5, $product->fresh()->stock);
            $this->assertDatabaseHas('orders', ['id' => $completedOrder->id]);
        }
    }

    public function test_deleting_a_seller_removes_products_and_files_but_keeps_reports_and_chat(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $seller = User::factory()->create(['role' => UserRole::User]);
        $buyer = User::factory()->create(['role' => UserRole::User]);
        $product = $this->makeProduct($seller, stock: 1);

        Storage::disk('public')->put('avatars/seller.jpg', 'avatar');
        Storage::disk('public')->put('products/foto.jpg', 'product-photo');
        $seller->update(['avatar_path' => 'avatars/seller.jpg']);
        ProductImage::create([
            'product_id' => $product->id,
            'path' => 'products/foto.jpg',
            'sort_order' => 0,
            'is_primary' => true,
        ]);

        $conversation = Conversation::create([
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
            'product_id' => $product->id,
            'product_name_snapshot' => $product->title,
        ]);
        Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $seller->id,
            'body' => 'Pesan penjual tetap tersimpan.',
        ]);

        $feedback = Feedback::create([
            'user_id' => $buyer->id,
            'type' => FeedbackType::ProductReport,
            'product_id' => $product->id,
            'category' => 'Penipuan / indikasi penipuan',
            'title' => 'Laporan produk tetap tersimpan',
            'description' => 'Laporan produk harus tetap ada setelah produk dihapus.',
            'status' => FeedbackStatus::Pending,
        ]);

        app(AccountDeletionService::class)->delete($admin, $seller);

        $this->assertNull(Product::withTrashed()->find($product->id));
        $this->assertDatabaseMissing('product_images', ['product_id' => $product->id]);
        Storage::disk('public')->assertMissing('avatars/seller.jpg');
        Storage::disk('public')->assertMissing('products/foto.jpg');
        $this->assertSame(0, AccountDeletionFileCleanup::query()->where('status', '!=', 'completed')->count());
        $this->assertDatabaseHas('feedbacks', ['id' => $feedback->id, 'product_id' => null]);
        $this->assertDatabaseHas('conversations', ['id' => $conversation->id]);
        $this->assertDatabaseHas('messages', ['body' => 'Pesan penjual tetap tersimpan.']);
        $this->assertDatabaseHas('admin_activity_logs', ['action' => 'user.anonymized', 'target_id' => $seller->id]);
    }

    public function test_account_deletion_rolls_back_completely_when_a_database_step_fails(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $target = User::factory()->create(['role' => UserRole::User]);
        $seller = User::factory()->create(['role' => UserRole::User]);
        $product = $this->makeProduct($seller, stock: 3);

        Storage::disk('public')->put('avatars/rollback.jpg', 'avatar');
        $target->update(['avatar_path' => 'avatars/rollback.jpg']);

        $order = $this->makeOrder($target, $seller, OrderStatus::PendingConfirmation);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_title' => $product->title,
            'unit_price' => $product->price,
            'quantity' => 2,
            'line_total' => $product->price * 2,
        ]);

        DB::table('sessions')->insert([
            'id' => 'session-rollback',
            'user_id' => $target->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => 'payload',
            'last_activity' => time(),
        ]);

        DB::statement("CREATE TRIGGER reject_account_activity_log BEFORE INSERT ON admin_activity_logs BEGIN SELECT RAISE(ABORT, 'forced activity log failure'); END");
        $this->withoutExceptionHandling();

        try {
            app(AccountDeletionService::class)->delete($admin, $target);
            $this->fail('Penghapusan akun seharusnya gagal ketika log aktivitas gagal disimpan.');
        } catch (Throwable $exception) {
            $this->assertInstanceOf(QueryException::class, $exception);
        }

        $target->refresh();
        $this->assertNotSame('Akun Tidak Ditemukan', $target->name);
        $this->assertNull($target->anonymized_at);
        $this->assertSame('avatars/rollback.jpg', $target->avatar_path);
        $this->assertDatabaseHas('orders', ['id' => $order->id]);
        $this->assertSame(3, $product->fresh()->stock);
        $this->assertDatabaseHas('sessions', ['id' => 'session-rollback']);
        $this->assertDatabaseHas('products', ['id' => $product->id]);
        Storage::disk('public')->assertExists('avatars/rollback.jpg');
        $this->assertDatabaseCount('admin_activity_logs', 0);
        $this->assertDatabaseCount('account_deletion_file_cleanups', 0);
    }

    private function makeProduct(User $seller, int $stock): Product
    {
        $suffix = Str::lower(Str::random(8));
        $category = Category::create([
            'name' => 'Kategori '.$suffix,
            'slug' => 'kategori-'.$suffix,
            'is_active' => true,
        ]);

        return Product::create([
            'user_id' => $seller->id,
            'category_id' => $category->id,
            'title' => 'Produk '.$suffix,
            'slug' => 'produk-'.$suffix,
            'description' => 'Deskripsi produk pengujian penghapusan akun.',
            'price' => 10000,
            'condition' => ProductCondition::AsIs,
            'stock' => $stock,
            'status' => ProductStatus::Active,
        ]);
    }

    private function makeOrder(User $buyer, User $seller, OrderStatus $status): Order
    {
        $point = MeetingPoint::create([
            'name' => 'Titik '.Str::upper(Str::random(6)),
            'location_detail' => 'Area kampus PCR.',
            'is_active' => true,
        ]);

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
            'completed_at' => $status === OrderStatus::Completed ? now() : null,
            'cancelled_at' => $status === OrderStatus::Cancelled ? now() : null,
        ]);
    }
}
