<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\MeetingPoint;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('public');
    }

    public function test_only_admin_and_user_routes_are_available_and_separated(): void
    {
        $user = $this->makeUser(UserRole::User, 'student@mahasiswa.pcr.ac.id');
        $admin = $this->makeUser(UserRole::Admin, 'admin@pcr.ac.id');
        $publicProduct = $this->makeProduct($user);

        $this->get(route('home'))->assertOk();
        $this->get(route('catalog.index'))->assertOk();
        $this->get(route('products.show', $publicProduct))->assertOk();

        $this->actingAs($user)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($user)->get('/super-admin/admins')->assertNotFound();
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('Kelola User')->assertSee('Riwayat aktivitas terbaru')->assertDontSee('Kelola Admin');
        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.categories.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.transactions.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.activity.index'))->assertOk();
        $this->actingAs($admin)->get(route('catalog.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('home'))->assertForbidden();
        $this->actingAs($admin)->get(route('products.show', $publicProduct))->assertForbidden();
        $this->actingAs($admin)->get('/profile')->assertForbidden();
        $this->actingAs($admin)->get('/super-admin/activity')->assertNotFound();
        $this->actingAs($user)->get('/my/warnings')->assertNotFound();
    }

    public function test_admin_can_change_only_user_name_from_user_management(): void
    {
        $admin = $this->makeUser(UserRole::Admin, 'admin@pcr.ac.id');
        $originalPassword = 'OriginalPass123';
        $user = $this->makeUser(UserRole::User, 'student@mahasiswa.pcr.ac.id', [
            'password' => Hash::make($originalPassword),
            'is_active' => true,
        ]);
        $originalEmail = $user->email;

        $this->actingAs($admin)->get(route('admin.users.show', $user))->assertOk();
        $this->actingAs($admin)->get(route('admin.users.edit', $user))->assertOk();
        $this->actingAs($admin)->put(route('admin.users.update', $user), [
            'name' => 'Updated Student',
            'email' => 'changed@mahasiswa.pcr.ac.id',
            'password' => 'ChangedPass123',
            'role' => UserRole::Admin->value,
            'is_active' => false,
        ])->assertRedirect(route('admin.users.show', $user));
        $freshUser = $user->fresh();
        $this->assertSame('Updated Student', $freshUser->name);
        $this->assertSame($originalEmail, $freshUser->email);
        $this->assertTrue(Hash::check($originalPassword, $freshUser->password));
        $this->assertSame(UserRole::User, $freshUser->role);
        $this->assertTrue($freshUser->is_active);
        $this->actingAs($admin)->post('/super-admin/admins', [])->assertNotFound();
    }

    public function test_user_cannot_access_admin_user_management(): void
    {
        $user = $this->makeUser(UserRole::User, 'student@mahasiswa.pcr.ac.id');

        $this->actingAs($user)->put(route('admin.users.update', $user), ['name' => 'Tidak Boleh'])
            ->assertForbidden();
    }

    public function test_admin_can_anonymize_user_through_delete_endpoint(): void
    {
        $admin = $this->makeUser(UserRole::Admin, 'admin@pcr.ac.id');
        $user = $this->makeUser(UserRole::User, 'student@mahasiswa.pcr.ac.id', [
            'phone' => '081234567890',
            'student_id' => '2021001',
            'bio' => 'Bio asli sebelum penghapusan.',
        ]);

        $this->actingAs($admin)->delete(route('admin.users.destroy', $user))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Akun Tidak Ditemukan',
            'email' => 'akun-'.$user->id.'-dihapus@invalid.reloo',
            'is_active' => 0,
        ]);

        $anonymized = $user->fresh();
        $this->assertNotNull($anonymized->anonymized_at);
        $this->assertNull($anonymized->phone);
        $this->assertNull($anonymized->student_id);
        $this->assertNull($anonymized->bio);
        $this->assertDatabaseHas('admin_activity_logs', [
            'action' => 'user.anonymized',
            'target_type' => 'user',
            'target_id' => $user->id,
        ]);
    }

    public function test_guest_and_user_cannot_delete_user(): void
    {
        $target = $this->makeUser(UserRole::User, 'target@mahasiswa.pcr.ac.id');
        $user = $this->makeUser(UserRole::User, 'student@mahasiswa.pcr.ac.id');

        $this->delete(route('admin.users.destroy', $target))->assertRedirect(route('login'));
        $this->actingAs($user)->delete(route('admin.users.destroy', $target))->assertForbidden();
        $this->assertDatabaseHas('users', ['id' => $target->id, 'anonymized_at' => null]);
    }

    public function test_admin_can_manage_categories_and_moves_products_to_lainnya_on_delete_or_deactivate(): void
    {
        $admin = $this->makeUser(UserRole::Admin, 'admin@pcr.ac.id');
        $category = Category::create(['name' => 'Aksesori', 'slug' => 'aksesori', 'is_active' => true, 'sort_order' => 0]);

        $this->actingAs($admin)->get(route('admin.categories.index', ['q' => 'Aksesori']))->assertOk()->assertSee('Aksesori');
        $this->actingAs($admin)->put(route('admin.categories.update', $category), [
            'name' => 'Aksesori Kampus', 'description' => 'Perlengkapan kampus', 'is_active' => 1, 'sort_order' => 2,
        ])->assertRedirect(route('admin.categories.index'));
        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'Aksesori Kampus']);

        $product = $this->makeProduct($this->makeUser(UserRole::User, 'owner@mahasiswa.pcr.ac.id'), ['category_id' => $category->id]);
        $this->actingAs($admin)->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
        $lainnya = Category::where('slug', 'lainnya')->firstOrFail();
        $this->assertDatabaseHas('products', ['id' => $product->id, 'category_id' => $lainnya->id, 'price' => $product->price, 'stock' => $product->stock]);

        $this->actingAs($admin)->delete(route('admin.categories.destroy', $lainnya))->assertSessionHasErrors('category');
        $this->actingAs($admin)->put(route('admin.categories.update', $lainnya), [
            'name' => 'Lainnya', 'description' => '', 'is_active' => 0, 'sort_order' => 9999,
        ])->assertSessionHasErrors('is_active');
    }

    public function test_admin_can_manage_meeting_points_and_delete_used_location_while_keeping_order_snapshot(): void
    {
        $admin = $this->makeUser(UserRole::Admin, 'admin@pcr.ac.id');
        $point = MeetingPoint::create(['name' => 'Lokasi Lama', 'location_detail' => 'Gedung A', 'is_active' => true]);

        $this->actingAs($admin)->get(route('admin.meeting-points.index'))->assertOk()->assertSee('Lokasi Lama');
        $this->actingAs($admin)->post(route('admin.meeting-points.store'), [
            'name' => 'Lokasi Baru', 'location_detail' => 'Gedung B', 'description' => 'Area uji', 'is_active' => 1, 'sort_order' => 0,
        ])->assertRedirect(route('admin.meeting-points.index'));
        $this->actingAs($admin)->put(route('admin.meeting-points.update', $point), [
            'name' => 'Lokasi Diperbarui', 'location_detail' => 'Gedung C', 'description' => '', 'is_active' => 0, 'sort_order' => 1,
        ])->assertRedirect(route('admin.meeting-points.index'));
        $this->assertDatabaseHas('meeting_points', ['id' => $point->id, 'name' => 'Lokasi Diperbarui', 'is_active' => 0]);

        $point->refresh();
        $order = $point->orders()->create([
            'order_number' => 'RLO-LOCATION-TEST', 'buyer_id' => $admin->id, 'seller_id' => $admin->id,
            'meeting_point_name' => $point->name, 'meeting_point_detail' => $point->location_detail,
            'subtotal' => 1000, 'total' => 1000,
        ]);
        $snapshot = ['name' => $order->meeting_point_name, 'detail' => $order->meeting_point_detail];

        $this->actingAs($admin)->delete(route('admin.meeting-points.destroy', $point))
            ->assertRedirect(route('admin.meeting-points.index'));

        $this->assertDatabaseMissing('meeting_points', ['id' => $point->id]);
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'meeting_point_id' => null,
            'meeting_point_name' => $snapshot['name'],
            'meeting_point_detail' => $snapshot['detail'],
        ]);
        $this->assertDatabaseHas('admin_activity_logs', [
            'action' => 'meeting_point.deleted',
            'target_id' => $point->id,
        ]);
    }

    public function test_meeting_point_lainnya_is_seeded_and_cannot_be_deleted_or_disabled_by_admin(): void
    {
        $admin = $this->makeUser(UserRole::Admin, 'admin-lainnya@pcr.ac.id');

        $this->seed(\Database\Seeders\MarketplaceReferenceSeeder::class);
        $fallback = MeetingPoint::query()->whereRaw('LOWER(name) = ?', ['lainnya'])->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.meeting-points.index'))
            ->assertOk();

        $this->actingAs($admin)
            ->delete(route('admin.meeting-points.destroy', $fallback))
            ->assertSessionHasErrors('meeting_point');

        $this->actingAs($admin)
            ->put(route('admin.meeting-points.update', $fallback), [
                'name' => 'Lainnya',
                'description' => $fallback->description,
                'location_detail' => $fallback->location_detail,
                'is_active' => 0,
                'sort_order' => $fallback->sort_order,
            ])
            ->assertSessionHasErrors('meeting_point');

        $this->assertDatabaseHas('meeting_points', [
            'id' => $fallback->id,
            'name' => 'Lainnya',
            'is_active' => 1,
        ]);
    }

    public function test_user_and_guest_cannot_access_meeting_point_management(): void
    {
        $user = $this->makeUser(UserRole::User, 'student@mahasiswa.pcr.ac.id');

        $this->get(route('admin.meeting-points.index'))->assertRedirect(route('login'));
        $this->actingAs($user)->get(route('admin.meeting-points.index'))->assertForbidden();
    }

    public function test_admin_moderates_products_and_removes_public_listing_without_losing_transaction_history(): void
    {
        $admin = $this->makeUser(UserRole::Admin, 'admin@pcr.ac.id');
        $seller = $this->makeUser(UserRole::User, 'seller@mahasiswa.pcr.ac.id');
        $product = $this->makeProduct($seller);
        Storage::disk('public')->put('products/moderated.jpg', 'photo');
        $image = ProductImage::create(['product_id' => $product->id, 'path' => 'products/moderated.jpg', 'is_primary' => true]);

        $this->actingAs($admin)->post(route('admin.products.moderate', $product), [
            'status' => ProductStatus::Hidden->value, 'reason' => 'Postingan perlu diperbaiki sebelum ditayangkan.',
        ])->assertRedirect();
        $this->assertDatabaseHas('products', ['id' => $product->id, 'status' => ProductStatus::Hidden->value]);
        $this->assertDatabaseHas('admin_activity_logs', ['action' => 'product.hidden']);
        $this->actingAs($seller)->get(route('my-products.index'))->assertOk()->assertSee('Postingan perlu diperbaiki');

        $this->actingAs($admin)->delete(route('admin.products.remove', $product), [
            'reason' => 'Postingan melanggar aturan marketplace.',
        ])->assertRedirect();
        $this->assertSoftDeleted('products', ['id' => $product->id]);
        Storage::disk('public')->assertExists($image->path);
        $this->assertDatabaseHas('product_moderation_events', ['product_id' => $product->id, 'action' => 'removed_from_public']);
        $this->actingAs($admin)->delete(route('admin.products.destroy', $product), [
            'confirmation' => $product->title, 'reason' => 'Produk dihapus setelah moderasi selesai.',
        ])->assertRedirect(route('admin.products.index'));
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        $this->assertDatabaseHas('product_moderation_events', ['product_id' => null, 'product_title' => $product->title]);
    }

    public function test_admin_can_list_search_filter_and_view_product_without_edit_endpoint(): void
    {
        $admin = $this->makeUser(UserRole::Admin, 'admin@pcr.ac.id');
        $seller = $this->makeUser(UserRole::User, 'seller@mahasiswa.pcr.ac.id');
        $product = $this->makeProduct($seller, ['title' => 'Produk Admin Uji']);

        $this->actingAs($admin)->get(route('admin.products.index', ['q' => 'Produk Admin Uji', 'category_id' => $product->category_id]))
            ->assertOk()->assertSee('Produk Admin Uji');
        $this->actingAs($admin)->get(route('admin.products.show', $product))->assertOk()->assertSee('Produk Admin Uji');
        $this->actingAs($admin)->get(route('admin.products.index', ['status' => 'deleted']))->assertOk();
        $this->assertFalse(
            collect(app('router')->getRoutes()->getRoutesByName())->keys()->contains('admin.products.update')
        );
    }

    public function test_user_and_guest_cannot_access_admin_product_management(): void
    {
        $seller = $this->makeUser(UserRole::User, 'seller@mahasiswa.pcr.ac.id');
        $product = $this->makeProduct($seller);

        $this->get(route('admin.products.index'))->assertRedirect(route('login'));
        $this->actingAs($seller)->get(route('admin.products.index'))->assertForbidden();
        $this->actingAs($seller)->get(route('admin.products.show', $product))->assertForbidden();
    }

    public function test_admin_transaction_pages_are_read_only(): void
    {
        $admin = $this->makeUser(UserRole::Admin, 'admin@pcr.ac.id');
        $buyer = $this->makeUser(UserRole::User, 'buyer@mahasiswa.pcr.ac.id');
        $seller = $this->makeUser(UserRole::User, 'seller@mahasiswa.pcr.ac.id');
        $meetingPoint = MeetingPoint::create(['name' => 'Titik Uji PCR', 'location_detail' => 'Gedung utama', 'is_active' => true]);
        $product = $this->makeProduct($seller, ['stock' => 0, 'status' => ProductStatus::Inactive]);
        $order = Order::create([
            'order_number' => 'RLO-TEST-0001', 'buyer_id' => $buyer->id, 'seller_id' => $seller->id,
            'meeting_point_id' => $meetingPoint->id, 'meeting_point_name' => $meetingPoint->name,
            'meeting_point_detail' => $meetingPoint->location_detail, 'subtotal' => 10000, 'total' => 10000,
        ]);
        OrderItem::create(['order_id' => $order->id, 'product_id' => $product->id, 'product_title' => $product->title, 'unit_price' => 10000, 'quantity' => 1, 'line_total' => 10000]);

        $this->actingAs($admin)->get(route('admin.transactions.show', $order))->assertOk()->assertSee('COD')->assertSee('Titik Uji PCR');
        $this->assertFalse(collect(app('router')->getRoutes()->getRoutesByName())->keys()->contains('admin.transactions.update-status'));
        $this->actingAs($admin)->get(route('admin.transactions.show', $order))->assertOk()->assertSee('Pemantauan Admin');
        $this->assertSame(0, $product->fresh()->stock);
        $this->assertSame(OrderStatus::PendingConfirmation, $order->fresh()->status);
    }

    public function test_admin_seeder_is_idempotent_and_preserves_primary_account(): void
    {
        $primaryAdmin = User::factory()->create([
            'id' => 1,
            'name' => 'Admin Utama',
            'email' => 'admin@pcr.ac.id',
            'role' => UserRole::Admin,
        ]);

        $this->seed(AdminSeeder::class);
        $this->seed(AdminSeeder::class);

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseHas('users', ['id' => $primaryAdmin->id, 'email' => 'admin@pcr.ac.id', 'role' => UserRole::Admin->value]);
    }

    private function makeUser(UserRole $role, string $email, array $attributes = []): User
    {
        return User::factory()->create([
            'name' => ucfirst(strstr($email, '@', true) ?: 'Account'), 'email' => $email, 'role' => $role, ...$attributes,
        ]);
    }

    private function makeProduct(User $seller, array $attributes = []): Product
    {
        $slug = Str::slug(fake()->unique()->sentence(3));
        $category = isset($attributes['category_id']) ? Category::findOrFail($attributes['category_id']) : Category::create([
            'name' => 'Kategori '.Str::uuid(), 'slug' => $slug, 'is_active' => true,
        ]);

        return Product::create([
            'user_id' => $seller->id, 'category_id' => $category->id, 'title' => 'Produk Uji '.Str::random(5),
            'slug' => Str::slug(fake()->unique()->sentence(3)), 'description' => 'Deskripsi produk pengujian.',
            'price' => 10000, 'condition' => ProductCondition::AsIs, 'stock' => 1, 'status' => ProductStatus::Active,
            ...$attributes,
        ]);
    }
}
