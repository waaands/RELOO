<?php

namespace Tests\Feature;

use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_authenticated_user_can_add_product_and_stock_is_not_reduced(): void
    {
        $buyer = User::factory()->create();
        $product = $this->makeProduct(stock: 4);

        $this->actingAs($buyer)->post(route('cart.items.store', $product))
            ->assertRedirect(route('cart.index'))->assertSessionHas('success');

        $this->assertDatabaseHas('cart_items', ['cart_id' => $buyer->cart->id, 'product_id' => $product->id, 'quantity' => 1]);
        $this->assertSame(4, $product->fresh()->stock);
        $this->actingAs($buyer)->get(route('cart.index'))->assertOk()
            ->assertSee($product->title)->assertSee('Tambah jumlah')->assertSee('Hapus');
    }

    public function test_adding_same_product_twice_increments_the_existing_cart_item(): void
    {
        $buyer = User::factory()->create();
        $product = $this->makeProduct(stock: 3);

        $this->actingAs($buyer)->post(route('cart.items.store', $product))->assertRedirect(route('cart.index'));
        $this->post(route('cart.items.store', $product))->assertRedirect(route('cart.index'));

        $this->assertDatabaseCount('cart_items', 1);
        $this->assertDatabaseHas('cart_items', ['cart_id' => $buyer->cart->id, 'product_id' => $product->id, 'quantity' => 2]);
        $this->assertSame(3, $product->fresh()->stock);
    }

    public function test_user_can_update_quantity_within_stock_and_excess_quantity_is_rejected(): void
    {
        $buyer = User::factory()->create();
        $product = $this->makeProduct(stock: 4);
        $this->actingAs($buyer)->post(route('cart.items.store', $product));
        $item = CartItem::firstOrFail();

        $this->patch(route('cart.items.update', $item), ['quantity' => 3])
            ->assertRedirect(route('cart.index'))->assertSessionHas('success');
        $this->assertDatabaseHas('cart_items', ['id' => $item->id, 'quantity' => 3]);

        $this->patch(route('cart.items.update', $item), ['quantity' => 5])->assertSessionHasErrors('quantity');
        $this->patch(route('cart.items.update', $item), ['quantity' => 0])->assertSessionHasErrors('quantity');
        $this->assertDatabaseHas('cart_items', ['id' => $item->id, 'quantity' => 3]);
        $this->assertSame(4, $product->fresh()->stock);
    }

    public function test_user_can_remove_cart_item(): void
    {
        $buyer = User::factory()->create();
        $product = $this->makeProduct();
        $this->actingAs($buyer)->post(route('cart.items.store', $product));
        $item = CartItem::firstOrFail();

        $this->delete(route('cart.items.destroy', $item))->assertRedirect(route('cart.index'))->assertSessionHas('success');
        $this->assertDatabaseMissing('cart_items', ['id' => $item->id]);
    }

    public function test_cart_updates_return_json_state_for_ajax_clients(): void
    {
        $buyer = User::factory()->create();
        $product = $this->makeProduct(stock: 4);
        $this->actingAs($buyer)->post(route('cart.items.store', $product));
        $item = CartItem::firstOrFail();

        $this->patchJson(route('cart.items.update', $item), ['quantity' => 2])
            ->assertOk()
            ->assertJsonPath('data.cart_count', 2)
            ->assertJsonPath('data.total', 50000);

        $this->deleteJson(route('cart.items.destroy', $item))
            ->assertOk()
            ->assertJsonPath('data.cart_count', 0)
            ->assertJsonPath('data.total', 0);
    }

    public function test_user_cannot_add_their_own_product_or_unavailable_product(): void
    {
        $seller = User::factory()->create();
        $ownProduct = $this->makeProduct($seller, stock: 3);
        $hiddenProduct = $this->makeProduct(stock: 3, status: ProductStatus::Hidden);
        $emptyProduct = $this->makeProduct(stock: 0);

        $this->actingAs($seller)->post(route('cart.items.store', $ownProduct))->assertSessionHasErrors('product');
        $this->post(route('cart.items.store', $hiddenProduct))->assertSessionHasErrors('product');
        $this->post(route('cart.items.store', $emptyProduct))->assertSessionHasErrors('product');

        $this->assertDatabaseCount('cart_items', 0);
        $this->assertSame(3, $ownProduct->fresh()->stock);
        $this->get(route('products.show', $ownProduct))->assertOk()->assertDontSee('Tambah ke Keranjang');
    }

    public function test_user_cannot_manage_cart_item_owned_by_another_user(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $product = $this->makeProduct(stock: 5);
        $item = Cart::create(['user_id' => $owner->id])->items()->create(['product_id' => $product->id, 'quantity' => 1]);

        $this->actingAs($otherUser)->patch(route('cart.items.update', $item), ['quantity' => 2])->assertNotFound();
        $this->delete(route('cart.items.destroy', $item))->assertNotFound();
        $this->assertDatabaseHas('cart_items', ['id' => $item->id, 'quantity' => 1]);
    }

    public function test_cart_routes_require_authentication_and_catalog_detail_links_to_cart(): void
    {
        $product = $this->makeProduct(stock: 2);

        $this->get(route('cart.index'))->assertRedirect(route('login'));
        $this->post(route('cart.items.store', $product))->assertRedirect(route('login'));
        $this->get(route('products.show', $product))->assertOk()->assertSee('Beli')
            ->assertSee('href="'.route('products.buy', $product).'"', false);
        $this->get(route('products.buy', $product))->assertRedirect(route('login'));
    }

    private function makeProduct(?User $seller = null, int $stock = 1, ProductStatus $status = ProductStatus::Active): Product
    {
        $seller ??= User::factory()->create();
        $suffix = Str::lower(Str::random(8));
        $category = Category::create(['name' => 'Kategori '.$suffix, 'slug' => 'kategori-'.$suffix, 'is_active' => true]);

        return Product::create([
            'user_id' => $seller->id,
            'category_id' => $category->id,
            'title' => 'Produk '.$suffix,
            'slug' => 'produk-'.$suffix,
            'description' => 'Deskripsi produk untuk pengujian keranjang.',
            'price' => 25000,
            'condition' => ProductCondition::AsIs,
            'stock' => $stock,
            'status' => $status,
        ]);
    }
}
