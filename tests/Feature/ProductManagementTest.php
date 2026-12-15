<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\MeetingPoint;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProductManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('public');
    }

    public function test_user_can_create_product_with_multiple_images_and_first_image_as_primary(): void
    {
        $seller = User::factory()->create();
        $category = $this->createCategory();

        $this->actingAs($seller)->get(route('my-products.create'))->assertOk()->assertSee('Pasang produk');

        $response = $this->actingAs($seller)->post(route('my-products.store'), [
            'title' => 'Kalkulator Ilmiah',
            'description' => 'Kalkulator masih berfungsi dengan baik.',
            'price' => 125000,
            'category_id' => $category->id,
            'condition' => ProductCondition::AsIs->value,
            'images' => [
                UploadedFile::fake()->image('depan.jpg'),
                UploadedFile::fake()->image('belakang.png'),
            ],
        ]);

        $response->assertRedirect(route('my-products.index'));
        $product = Product::where('title', 'Kalkulator Ilmiah')->firstOrFail();
        $this->assertSame(ProductStatus::Active, $product->status);
        $this->assertSame(1, $product->stock);
        $this->assertSame(1, $product->images()->where('is_primary', true)->count());
        $this->assertSame(2, $product->images()->count());
        $buyer = User::factory()->create();
        $this->actingAs($buyer)->get(route('home'))->assertOk()->assertSee('Kalkulator Ilmiah');

        foreach ($product->images as $image) {
            Storage::disk('public')->assertExists($image->path);
        }
    }

    public function test_user_can_edit_and_delete_own_product(): void
    {
        $seller = User::factory()->create();
        $category = $this->createCategory();
        $product = $this->createProduct($seller, $category);
        $image = $this->createProductImage($product, 'products/cover.jpg', true);

        $this->actingAs($seller)->get(route('my-products.edit', $product))->assertOk()->assertSee('Edit produk');

        $this->actingAs($seller)->put(route('my-products.update', $product), [
            'title' => 'Kalkulator Revisi',
            'description' => 'Deskripsi yang sudah diperbarui.',
            'price' => 100000,
            'category_id' => $category->id,
            'condition' => ProductCondition::NewWithTag->value,
            'stock' => 3,
            'primary_existing' => $image->id,
        ])->assertRedirect(route('my-products.index'));

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'title' => 'Kalkulator Revisi',
            'price' => 100000,
            'stock' => 3,
            'status' => ProductStatus::Active->value,
        ]);

        $product->refresh();
        $slug = $product->slug;
        $this->delete(route('my-products.destroy', $product))
            ->assertRedirect(route('my-products.index'));

        // Tanpa riwayat transaksi, produk beserta baris fotonya dihapus permanen.
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        $this->assertDatabaseMissing('product_images', ['id' => $image->id]);
        $this->post(route('logout'));
        $this->get(route('products.show', ['product' => $slug]))->assertNotFound();
    }

    public function test_user_cannot_edit_or_delete_another_users_product(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $product = $this->createProduct($owner, $this->createCategory());

        $this->actingAs($otherUser)->get(route('my-products.edit', $product))->assertForbidden();
        $this->put(route('my-products.update', $product), ['title' => 'Tidak boleh'])->assertForbidden();
        $this->delete(route('my-products.destroy', $product))->assertForbidden();

        $this->assertDatabaseHas('products', ['id' => $product->id, 'title' => 'Produk Tes']);
    }

    public function test_user_cannot_delete_product_with_active_transaction(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $product = $this->createProduct($seller, $this->createCategory());

        foreach ([OrderStatus::PendingConfirmation, OrderStatus::Confirmed, OrderStatus::ReadyForHandover] as $status) {
            $this->makeOrderFor($buyer, $seller, $product, $status);

            $this->actingAs($seller)->delete(route('my-products.destroy', $product))
                ->assertRedirect(route('my-products.index'))
                ->assertSessionHas('error');

            $this->assertNotNull($product->fresh());
        }

        $this->assertDatabaseCount('order_items', 3);
        $this->assertSame(1, $product->fresh()->stock);
    }

    public function test_owner_can_delete_product_with_finished_history_without_breaking_history(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $category = $this->createCategory();
        $completed = $this->createProduct($seller, $category, ['title' => 'Produk Selesai']);
        $cancelled = $this->createProduct($seller, $category, ['title' => 'Produk Dibatalkan']);
        Storage::disk('public')->put('products/riwayat-transaksi.jpg', 'foto');
        $this->createProductImage($completed, 'products/riwayat-transaksi.jpg', true);
        $completedOrder = $this->makeOrderFor($buyer, $seller, $completed, OrderStatus::Completed);
        $cancelledOrder = $this->makeOrderFor($buyer, $seller, $cancelled, OrderStatus::Cancelled);

        $this->actingAs($seller)->delete(route('my-products.destroy', $completed))
            ->assertRedirect(route('my-products.index'));
        $this->actingAs($seller)->delete(route('my-products.destroy', $cancelled))
            ->assertRedirect(route('my-products.index'));

        $this->assertSoftDeleted('products', ['id' => $completed->id]);
        $this->assertSoftDeleted('products', ['id' => $cancelled->id]);

        $this->assertDatabaseHas('order_items', [
            'order_id' => $completedOrder->id, 'product_id' => $completed->id,
            'product_title' => 'Produk Selesai', 'unit_price' => $completed->price,
        ]);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $cancelledOrder->id, 'product_id' => $cancelled->id,
            'product_title' => 'Produk Dibatalkan',
        ]);

        $this->actingAs($buyer)->get(route('orders.show', $completedOrder))->assertOk()->assertSee('Produk Selesai');
        $this->actingAs($buyer)->get(route('orders.show', $cancelledOrder))->assertOk()->assertSee('Produk Dibatalkan');

        // Foto yang masih menempel pada produk berriwayat tidak ikut dibersihkan.
        Storage::disk('public')->assertExists('products/riwayat-transaksi.jpg');
    }

    public function test_deleting_product_without_transaction_history_removes_it_and_unused_photos(): void
    {
        $seller = User::factory()->create();
        $product = $this->createProduct($seller, $this->createCategory());
        Storage::disk('public')->put('products/hapus-permanen.jpg', 'foto');
        $image = $this->createProductImage($product, 'products/hapus-permanen.jpg', true);

        $this->actingAs($seller)->delete(route('my-products.destroy', $product))
            ->assertRedirect(route('my-products.index'));

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        $this->assertDatabaseMissing('product_images', ['id' => $image->id]);
        Storage::disk('public')->assertMissing('products/hapus-permanen.jpg');
    }

    public function test_deleting_product_keeps_photos_still_used_by_another_product(): void
    {
        $seller = User::factory()->create();
        $category = $this->createCategory();
        $first = $this->createProduct($seller, $category, ['title' => 'Produk Pertama']);
        $second = $this->createProduct($seller, $category, ['title' => 'Produk Kedua']);
        Storage::disk('public')->put('products/foto-bersama.jpg', 'foto');
        $this->createProductImage($first, 'products/foto-bersama.jpg', true);
        $secondImage = $this->createProductImage($second, 'products/foto-bersama.jpg', true);

        $this->actingAs($seller)->delete(route('my-products.destroy', $first))
            ->assertRedirect(route('my-products.index'));

        $this->assertDatabaseMissing('products', ['id' => $first->id]);
        Storage::disk('public')->assertExists('products/foto-bersama.jpg');
        $this->assertDatabaseHas('product_images', ['id' => $secondImage->id, 'product_id' => $second->id]);
        $this->assertNotNull($second->fresh());
    }

    public function test_deleted_products_are_hidden_from_marketplace_pages(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $category = $this->createCategory();
        $withoutHistory = $this->createProduct($seller, $category, ['title' => 'Produk Dihapus Total']);
        $withHistory = $this->createProduct($seller, $category, ['title' => 'Produk Dihapus Bersejarah']);
        $this->makeOrderFor($buyer, $seller, $withHistory, OrderStatus::Completed);

        $this->actingAs($seller)->delete(route('my-products.destroy', $withoutHistory));
        $this->actingAs($seller)->delete(route('my-products.destroy', $withHistory));
        $this->post(route('logout'));

        $this->get(route('home'))->assertOk()
            ->assertDontSee('Produk Dihapus Total')
            ->assertDontSee('Produk Dihapus Bersejarah');
        $this->get(route('catalog.index', ['q' => 'Produk Dihapus']))->assertOk()
            ->assertDontSee('Produk Dihapus Total')
            ->assertDontSee('Produk Dihapus Bersejarah');
        $this->get(route('products.show', $withoutHistory))->assertNotFound();
        $this->get(route('products.show', $withHistory))->assertForbidden();

        $this->actingAs($buyer)->get(route('products.buy', $withoutHistory))->assertNotFound();
        $this->actingAs($buyer)->get(route('products.buy', $withHistory))->assertNotFound();
    }

    public function test_catalog_search_and_filters_match_title_category_and_condition(): void
    {
        $seller = User::factory()->create();
        $electronics = $this->createCategory('Elektronik', 'elektronik');
        $books = $this->createCategory('Buku', 'buku');
        $this->createProduct($seller, $electronics, [
            'title' => 'Kalkulator Ilmiah',
            'condition' => ProductCondition::AsIs,
        ]);
        $this->createProduct($seller, $electronics, [
            'title' => 'Kalkulator Baru',
            'condition' => ProductCondition::NewWithTag,
        ]);
        $this->createProduct($seller, $books, ['title' => 'Buku Kalkulator']);

        $this->get(route('catalog.index', [
            'q' => 'Kalkulator',
            'category' => $electronics->slug,
            'condition' => ProductCondition::AsIs->value,
        ]))->assertOk()->assertSee('Kalkulator Ilmiah')->assertDontSee('Kalkulator Baru')->assertDontSee('Buku Kalkulator');
    }

    public function test_catalog_hides_inactive_hidden_deleted_and_out_of_stock_products(): void
    {
        $seller = User::factory()->create();
        $category = $this->createCategory();
        $this->createProduct($seller, $category, ['title' => 'Produk Tersedia']);
        $this->createProduct($seller, $category, ['title' => 'Produk Hidden', 'status' => ProductStatus::Hidden]);
        $this->createProduct($seller, $category, ['title' => 'Produk Inactive', 'status' => ProductStatus::Inactive]);
        $this->createProduct($seller, $category, ['title' => 'Produk Habis', 'stock' => 0]);
        $deleted = $this->createProduct($seller, $category, ['title' => 'Produk Deleted']);
        $deleted->delete();

        $this->get(route('home'))->assertOk()
            ->assertSee('Produk Tersedia')
            ->assertDontSee('Produk Hidden')
            ->assertDontSee('Produk Inactive')
            ->assertDontSee('Produk Habis')
            ->assertDontSee('Produk Deleted');
    }

    public function test_product_detail_displays_the_gallery_images(): void
    {
        $seller = User::factory()->create();
        $product = $this->createProduct($seller, $this->createCategory());
        $this->createProductImage($product, 'products/front.jpg', true);
        $this->createProductImage($product, 'products/back.jpg');

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('Produk Tes')
            ->assertSee(Storage::disk('public')->url('products/front.jpg'))
            ->assertSee(Storage::disk('public')->url('products/back.jpg'));
    }

    public function test_marketplace_product_cards_link_to_detail_without_a_buy_action(): void
    {
        $seller = User::factory()->create();
        $product = $this->createProduct($seller, $this->createCategory());
        $detailUrl = route('products.show', $product);

        $this->actingAs($seller)->get(route('home'))->assertOk()
            ->assertSee($product->title)
            ->assertSee('"isOwner":true', false)
            ->assertSee('Produk Anda')
            ->assertSee('p.isOwner?', false);
        $this->actingAs($seller)->get(route('catalog.index'))->assertOk()
            ->assertSee('<a href="'.$detailUrl.'" class="product-card-link">', false)
            ->assertSee('Produk Anda')
            ->assertSee('&quot;buyUrl&quot;:null', false)
            ->assertSee('&quot;chatUrl&quot;:null', false)
            ->assertDontSee('Beli COD');

        $this->actingAs($seller)->get($detailUrl)
            ->assertOk()
            ->assertDontSee(route('products.buy', $product), false)
            ->assertDontSee(route('conversations.start', $product), false)
            ->assertDontSee('Beli Sekarang');

        $buyer = User::factory()->create();
        $this->actingAs($buyer)->get($detailUrl)
            ->assertOk()
            ->assertSee(route('products.buy', $product), false)
            ->assertSee('Beli Sekarang');
    }

    public function test_all_six_conditions_can_be_created_filtered_and_displayed(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $category = $this->createCategory();

        foreach (ProductCondition::cases() as $index => $condition) {
            $title = 'Kondisi Tes '.($index + 1);
            $this->actingAs($seller)->post(route('my-products.store'), [
                'title' => $title,
                'description' => 'Produk untuk pengujian kondisi.',
                'price' => 25000 + $index,
                'category_id' => $category->id,
                'condition' => $condition->value,
                'images' => [UploadedFile::fake()->image('kondisi-'.$index.'.jpg')],
            ])->assertRedirect(route('my-products.index'));

            $product = Product::where('title', $title)->firstOrFail();
            $this->assertSame($condition, $product->condition);
            $this->actingAs($buyer)->get(route('catalog.index', ['condition' => $condition->value]))
                ->assertOk()
                ->assertSee($title)
                ->assertSee($condition->label());
            $this->actingAs($buyer)->get(route('products.show', $product))->assertOk()->assertSee($condition->label());
        }
    }

    public function test_product_condition_can_be_changed_to_each_valid_option(): void
    {
        $seller = User::factory()->create();
        $category = $this->createCategory();
        $product = $this->createProduct($seller, $category);
        $image = $this->createProductImage($product, 'products/edit-condition.jpg', true);

        foreach (ProductCondition::cases() as $condition) {
            $this->actingAs($seller)->put(route('my-products.update', $product), [
                'title' => $product->title,
                'description' => $product->description,
                'price' => $product->price,
                'category_id' => $category->id,
                'condition' => $condition->value,
                'stock' => $product->stock,
                'primary_existing' => $image->id,
            ])->assertRedirect(route('my-products.index'));

            $product->refresh();
            $this->assertSame($condition, $product->condition);
        }
    }

    public function test_admin_can_view_active_inactive_hidden_and_deleted_products(): void
    {
        $seller = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $category = $this->createCategory();
        $this->createProduct($seller, $category, ['title' => 'Produk Aktif']);
        $this->createProduct($seller, $category, ['title' => 'Produk Hidden', 'status' => ProductStatus::Hidden]);
        $this->createProduct($seller, $category, ['title' => 'Produk Inactive', 'status' => ProductStatus::Inactive]);
        $deleted = $this->createProduct($seller, $category, ['title' => 'Produk Deleted']);
        $deleted->delete();

        // Filter default "Semua" menampilkan produk yang belum dihapus dari publik.
        $this->actingAs($admin)->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('Produk Aktif')
            ->assertSee('Produk Hidden')
            ->assertSee('Produk Inactive')
            ->assertDontSee('Produk Deleted');

        // Produk soft-deleted tetap dapat dilihat melalui filter "deleted".
        $this->actingAs($admin)->get(route('admin.products.index', ['status' => 'deleted']))
            ->assertOk()
            ->assertSee('Produk Deleted')
            ->assertDontSee('Produk Aktif')
            ->assertDontSee('Produk Hidden')
            ->assertDontSee('Produk Inactive');
    }

    public function test_product_validation_rejects_invalid_price_stock_condition_category_and_photo(): void
    {
        $seller = User::factory()->create();

        $this->actingAs($seller)->post(route('my-products.store'), [
            'title' => 'Produk Tidak Valid',
            'description' => 'Data tidak valid.',
            'price' => 0,
            'category_id' => 999,
            'condition' => 'broken',
            'stock' => -1,
            'images' => [UploadedFile::fake()->create('file.txt', 10, 'text/plain')],
        ])->assertSessionHasErrors(['price', 'category_id', 'condition', 'stock', 'images.0']);

        $this->assertDatabaseCount('products', 0);
    }

    private function createCategory(string $name = 'Elektronik', string $slug = 'elektronik'): Category
    {
        return Category::create(['name' => $name, 'slug' => $slug, 'is_active' => true]);
    }

    /** @param array<string, mixed> $attributes */
    private function createProduct(User $seller, Category $category, array $attributes = []): Product
    {
        return Product::create([
            'user_id' => $seller->id,
            'category_id' => $category->id,
            'title' => 'Produk Tes',
            'slug' => fake()->unique()->slug(),
            'description' => 'Deskripsi produk tes.',
            'price' => 25000,
            'condition' => ProductCondition::AsIs,
            ...$attributes,
        ]);
    }

    private function createProductImage(Product $product, string $path, bool $primary = false): ProductImage
    {
        return $product->images()->create([
            'path' => $path,
            'sort_order' => $product->images()->count(),
            'is_primary' => $primary,
        ]);
    }

    private function makeOrderFor(User $buyer, User $seller, Product $product, OrderStatus $status, int $quantity = 1): Order
    {
        $point = MeetingPoint::create([
            'name' => 'Titik '.Str::upper(Str::random(6)),
            'location_detail' => 'Area kampus PCR.',
            'is_active' => true,
        ]);

        $order = Order::create([
            'order_number' => 'RLO-'.Str::upper(Str::random(10)),
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
            'meeting_point_id' => $point->id,
            'meeting_point_name' => $point->name,
            'meeting_point_detail' => $point->location_detail,
            'subtotal' => $product->price * $quantity,
            'total' => $product->price * $quantity,
            'status' => $status,
        ]);

        $order->items()->create([
            'product_id' => $product->id,
            'product_title' => $product->title,
            'unit_price' => $product->price,
            'quantity' => $quantity,
            'line_total' => $product->price * $quantity,
        ]);

        return $order;
    }
}
