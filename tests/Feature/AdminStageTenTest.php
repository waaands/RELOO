<?php

namespace Tests\Feature;

use App\Enums\FeedbackStatus;
use App\Enums\FeedbackType;
use App\Enums\OrderStatus;
use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Feedback;
use App\Models\MeetingPoint;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Notifications\MarketplaceActivityNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminStageTenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Notification::fake();
    }

    public function test_admin_dashboard_displays_actual_statistics_charts_and_recent_reports(): void
    {
        $admin = $this->makeUser(UserRole::Admin, 'admin@pcr.ac.id');
        $buyer = $this->makeUser(UserRole::User, 'buyer@mahasiswa.pcr.ac.id');
        $seller = $this->makeUser(UserRole::User, 'seller@mahasiswa.pcr.ac.id');
        $category = $this->makeCategory();
        $meetingPoint = $this->makeMeetingPoint();

        $this->makeProduct($seller, $category, ['title' => 'Produk Aktif Dashboard', 'status' => ProductStatus::Active, 'stock' => 2]);
        $this->makeProduct($seller, $category, ['title' => 'Produk Tersembunyi Dashboard', 'status' => ProductStatus::Hidden, 'stock' => 1]);

        $this->makeOrder($buyer, $seller, $meetingPoint, OrderStatus::Completed, 'RLO-DASH-COMPLETED');
        $this->makeOrder($buyer, $seller, $meetingPoint, OrderStatus::Cancelled, 'RLO-DASH-CANCELLED');
        $this->makeOrder($buyer, $seller, $meetingPoint, OrderStatus::PendingConfirmation, 'RLO-DASH-PENDING');

        $pendingReport = Feedback::create([
            'user_id' => $buyer->id,
            'type' => FeedbackType::Suggestion,
            'title' => 'Saran Dashboard Terbaru',
            'description' => 'Saran yang harus tampil pada laporan terbaru.',
            'status' => FeedbackStatus::Pending,
        ]);
        Feedback::create([
            'user_id' => $seller->id,
            'type' => FeedbackType::Bug,
            'title' => 'Bug Dashboard Selesai',
            'description' => 'Bug yang sudah selesai ditangani.',
            'status' => FeedbackStatus::Resolved,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $stats = $response->viewData('stats');
        $chart = $response->viewData('chart');

        $this->assertSame(2, $stats['users']);
        $this->assertSame(1, $stats['activeProducts']);
        $this->assertSame(3, $stats['transactions']);
        $this->assertSame(1, $stats['completedTransactions']);
        $this->assertSame(1, $stats['cancelledTransactions']);
        $this->assertSame(1, $stats['pendingReports']);

        $this->assertCount(6, $chart['labels']);
        $this->assertSame(3, array_sum($chart['orders']));
        $this->assertSame(2, array_sum($chart['products']));

        $response->assertSee('Grafik transaksi')
            ->assertSee('Grafik produk')
            ->assertSee('Laporan terbaru')
            ->assertSee($pendingReport->title);
    }

    public function test_category_crud_records_activity_and_moves_products_to_lainnya(): void
    {
        $admin = $this->makeUser(UserRole::Admin, 'admin@pcr.ac.id');
        $seller = $this->makeUser(UserRole::User, 'seller@mahasiswa.pcr.ac.id');

        $this->actingAs($admin)->post(route('admin.categories.store'), [
            'name' => 'Kategori Aktivitas',
            'description' => 'Kategori untuk pengujian aktivitas.',
            'is_active' => 1,
            'sort_order' => 3,
        ])->assertRedirect(route('admin.categories.index'));

        $category = Category::query()->where('name', 'Kategori Aktivitas')->firstOrFail();
        $this->assertDatabaseHas('admin_activity_logs', [
            'action' => 'category.created',
            'target_type' => 'category',
            'target_id' => $category->id,
        ]);

        $this->actingAs($admin)->put(route('admin.categories.update', $category), [
            'name' => 'Kategori Aktivitas Diperbarui',
            'description' => 'Deskripsi baru.',
            'is_active' => 1,
            'sort_order' => 4,
        ])->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseHas('admin_activity_logs', [
            'action' => 'category.updated',
            'target_type' => 'category',
            'target_id' => $category->id,
        ]);

        $product = $this->makeProduct($seller, $category, ['title' => 'Produk Kategori Aktivitas']);

        $this->actingAs($admin)->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories.index'));

        $lainnya = Category::query()->where('slug', 'lainnya')->firstOrFail();
        $this->assertDatabaseHas('products', ['id' => $product->id, 'category_id' => $lainnya->id]);
        $this->assertDatabaseHas('admin_activity_logs', [
            'action' => 'category.deleted',
            'target_type' => 'category',
            'target_id' => $category->id,
            'target_label' => 'Kategori Aktivitas Diperbarui',
        ]);
    }

    public function test_meeting_point_create_and_update_are_recorded_in_activity_history(): void
    {
        $admin = $this->makeUser(UserRole::Admin, 'admin@pcr.ac.id');

        $this->actingAs($admin)->post(route('admin.meeting-points.store'), [
            'name' => 'Lokasi Aktivitas',
            'description' => 'Deskripsi lokasi aktivitas.',
            'location_detail' => 'Gedung Serbaguna',
            'is_active' => 1,
            'sort_order' => 2,
        ])->assertRedirect(route('admin.meeting-points.index'));

        $point = MeetingPoint::query()->where('name', 'Lokasi Aktivitas')->firstOrFail();
        $this->assertDatabaseHas('admin_activity_logs', [
            'action' => 'meeting_point.created',
            'target_type' => 'meeting_point',
            'target_id' => $point->id,
        ]);

        $this->actingAs($admin)->put(route('admin.meeting-points.update', $point), [
            'name' => 'Lokasi Aktivitas Diperbarui',
            'description' => 'Deskripsi baru.',
            'location_detail' => 'Gedung Baru',
            'is_active' => 1,
            'sort_order' => 5,
        ])->assertRedirect(route('admin.meeting-points.index'));

        $this->assertDatabaseHas('admin_activity_logs', [
            'action' => 'meeting_point.updated',
            'target_type' => 'meeting_point',
            'target_id' => $point->id,
        ]);
    }

    public function test_admin_transaction_detail_shows_status_history_and_has_no_mutation_routes(): void
    {
        $admin = $this->makeUser(UserRole::Admin, 'admin@pcr.ac.id');
        $buyer = $this->makeUser(UserRole::User, 'buyer@mahasiswa.pcr.ac.id');
        $seller = $this->makeUser(UserRole::User, 'seller@mahasiswa.pcr.ac.id');
        $meetingPoint = $this->makeMeetingPoint();

        $order = $this->makeOrder($buyer, $seller, $meetingPoint, OrderStatus::Completed, 'RLO-HISTORY-0001');
        $history = $order->statusHistory();

        $this->actingAs($admin)->get(route('admin.transactions.show', $order))
            ->assertOk()
            ->assertSee('Riwayat Perubahan Status')
            ->assertSee($meetingPoint->name)
            ->assertSee($meetingPoint->location_detail);

        foreach ([OrderStatus::PendingConfirmation, OrderStatus::Confirmed, OrderStatus::ReadyForHandover, OrderStatus::Completed] as $index => $status) {
            $this->assertSame($status, $history[$index]['status']);
        }

        $routeNames = collect(Route::getRoutes()->getRoutesByName())->keys();

        foreach (['admin.transactions.update', 'admin.transactions.destroy', 'admin.transactions.cancel', 'admin.transactions.update-status'] as $forbiddenRoute) {
            $this->assertFalse($routeNames->contains($forbiddenRoute), 'Admin must not have transaction mutation route: '.$forbiddenRoute);
        }
    }

    public function test_product_moderation_requires_reason_and_never_exposes_product_edit_route(): void
    {
        $admin = $this->makeUser(UserRole::Admin, 'admin@pcr.ac.id');
        $seller = $this->makeUser(UserRole::User, 'seller@mahasiswa.pcr.ac.id');
        $product = $this->makeProduct($seller, $this->makeCategory(), ['title' => 'Produk Validasi Moderasi']);

        $this->actingAs($admin)->post(route('admin.products.moderate', $product), [
            'status' => ProductStatus::Hidden->value,
            'reason' => 'pendek',
        ])->assertSessionHasErrors('reason');

        $this->assertSame(ProductStatus::Active, $product->fresh()->status);
        $this->assertDatabaseCount('product_moderation_events', 0);

        $this->actingAs($admin)->post(route('admin.products.moderate', $product), [
            'status' => ProductStatus::Hidden->value,
            'reason' => 'Produk perlu diperiksa karena melanggar aturan katalog.',
        ])->assertRedirect();

        $this->assertSame(ProductStatus::Hidden, $product->fresh()->status);
        $this->assertDatabaseHas('product_moderation_events', [
            'product_id' => $product->id,
            'action' => 'hidden',
            'reason' => 'Produk perlu diperiksa karena melanggar aturan katalog.',
        ]);
        Notification::assertSentTo($seller, MarketplaceActivityNotification::class);

        $routeNames = collect(Route::getRoutes()->getRoutesByName())->keys();
        $this->assertFalse($routeNames->contains('admin.products.update'));
        $this->assertFalse($routeNames->contains('admin.products.edit'));
    }

    public function test_feedback_can_be_handled_persistently_but_not_deleted_by_admin(): void
    {
        $admin = $this->makeUser(UserRole::Admin, 'admin@pcr.ac.id');
        $user = $this->makeUser(UserRole::User, 'reporter@mahasiswa.pcr.ac.id');
        $feedback = Feedback::create([
            'user_id' => $user->id,
            'type' => FeedbackType::Criticism,
            'title' => 'Kritik Untuk Ditangani',
            'description' => 'Deskripsi kritik untuk pengujian penanganan.',
            'status' => FeedbackStatus::Pending,
        ]);

        $this->actingAs($admin)->patch(route('admin.feedback.update', $feedback), [
            'status' => FeedbackStatus::Reviewing->value,
            'admin_response' => 'Kritik sedang kami tinjau.',
        ])->assertRedirect();

        $this->actingAs($admin)->patch(route('admin.feedback.update', $feedback), [
            'status' => FeedbackStatus::Resolved->value,
            'admin_response' => 'Kritik sudah ditindaklanjuti.',
        ])->assertRedirect();

        $this->assertDatabaseHas('feedback_handling_logs', [
            'feedback_id' => $feedback->id,
            'from_status' => FeedbackStatus::Pending->value,
            'to_status' => FeedbackStatus::Reviewing->value,
        ]);
        $this->assertDatabaseHas('feedback_handling_logs', [
            'feedback_id' => $feedback->id,
            'from_status' => FeedbackStatus::Reviewing->value,
            'to_status' => FeedbackStatus::Resolved->value,
        ]);
        $this->assertDatabaseHas('admin_activity_logs', [
            'action' => 'feedback.handled',
            'target_id' => $feedback->id,
        ]);
        Notification::assertSentTo($user, MarketplaceActivityNotification::class);

        $routeNames = collect(Route::getRoutes()->getRoutesByName())->keys();
        $this->assertFalse($routeNames->contains('admin.feedback.destroy'));
        $this->assertDatabaseHas('feedbacks', ['id' => $feedback->id]);
    }

    public function test_admin_routes_are_protected_and_admin_cannot_enter_marketplace_area(): void
    {
        $admin = $this->makeUser(UserRole::Admin, 'admin@pcr.ac.id');
        $user = $this->makeUser(UserRole::User, 'student@mahasiswa.pcr.ac.id');

        $adminGetRoutes = [
            'admin.dashboard',
            'admin.users.index',
            'admin.products.index',
            'admin.categories.index',
            'admin.meeting-points.index',
            'admin.transactions.index',
            'admin.feedback.index',
            'admin.activity.index',
            'admin.appeals.index',
        ];

        foreach ($adminGetRoutes as $routeName) {
            $guestResponse = $this->get(route($routeName));
            $this->assertTrue(
                $guestResponse->isRedirect(route('login')),
                'Guest must be redirected from '.$routeName.', got status '.$guestResponse->status().'.'
            );
        }

        foreach ($adminGetRoutes as $routeName) {
            $this->actingAs($user)->get(route($routeName))->assertForbidden();
        }

        foreach ($adminGetRoutes as $routeName) {
            $this->actingAs($admin)->get(route($routeName))->assertOk();
        }

        $this->actingAs($user)->post(route('admin.categories.store'), [
            'name' => 'Kategori Ilegal', 'is_active' => 1, 'sort_order' => 0,
        ])->assertForbidden();
        $this->assertDatabaseMissing('categories', ['name' => 'Kategori Ilegal']);

        foreach (['cart.index', 'orders.index', 'feedback.index', 'profile.show', 'conversations.index'] as $marketplaceRoute) {
            $this->actingAs($admin)->get(route($marketplaceRoute))->assertForbidden();
        }

        $this->app['auth']->forgetGuards();
        $this->get(route('catalog.index'))->assertOk();
        $this->actingAs($user)->get(route('catalog.index'))->assertOk();
    }

    private function makeUser(UserRole $role, string $email): User
    {
        return User::factory()->create([
            'name' => ucfirst(strstr($email, '@', true) ?: 'Account'),
            'email' => $email,
            'role' => $role,
            'is_active' => true,
        ]);
    }

    private function makeCategory(string $name = 'Kategori Uji'): Category
    {
        $suffix = Str::lower(Str::random(6));

        return Category::create([
            'name' => $name.' '.$suffix,
            'slug' => Str::slug($name).'-'.$suffix,
            'is_active' => true,
        ]);
    }

    private function makeMeetingPoint(): MeetingPoint
    {
        return MeetingPoint::create([
            'name' => 'Titik Uji '.Str::random(5),
            'location_detail' => 'Gedung Uji '.Str::random(5),
            'is_active' => true,
        ]);
    }

    private function makeProduct(User $seller, Category $category, array $attributes = []): Product
    {
        $suffix = Str::lower(Str::random(8));

        return Product::create([
            'user_id' => $seller->id,
            'category_id' => $category->id,
            'title' => 'Produk '.$suffix,
            'slug' => 'produk-'.$suffix,
            'description' => 'Deskripsi produk pengujian admin.',
            'price' => 10000,
            'condition' => ProductCondition::AsIs,
            'stock' => 1,
            'status' => ProductStatus::Active,
            ...$attributes,
        ]);
    }

    private function makeOrder(
        User $buyer,
        User $seller,
        MeetingPoint $meetingPoint,
        OrderStatus $status,
        string $orderNumber,
    ): Order {
        return Order::create([
            'order_number' => $orderNumber,
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
            'meeting_point_id' => $meetingPoint->id,
            'meeting_point_name' => $meetingPoint->name,
            'meeting_point_detail' => $meetingPoint->location_detail,
            'status' => $status,
            'payment_method' => 'cod',
            'subtotal' => 10000,
            'total' => 10000,
            'confirmed_at' => in_array($status, [OrderStatus::Confirmed, OrderStatus::ReadyForHandover, OrderStatus::Completed], true) ? now()->addMinute() : null,
            'ready_at' => in_array($status, [OrderStatus::ReadyForHandover, OrderStatus::Completed], true) ? now()->addMinutes(2) : null,
            'completed_at' => $status === OrderStatus::Completed ? now()->addMinutes(3) : null,
            'cancelled_at' => $status === OrderStatus::Cancelled ? now()->addMinute() : null,
            'cancellation_reason' => $status === OrderStatus::Cancelled ? 'Dibatalkan untuk pengujian.' : null,
        ]);
    }
}
