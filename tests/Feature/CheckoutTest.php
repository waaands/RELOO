<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\MeetingPoint;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;
use Throwable;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_user_can_checkout_one_product_as_cod_and_order_uses_database_price(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $product = $this->makeProduct($seller, price: 17500, stock: 4);
        $item = $this->putInCart($buyer, $product, 2);
        $point = $this->makeMeetingPoint();

        $this->actingAs($buyer)->post(route('checkout.store'), [
            'item_ids' => [$item->id], 'meeting_point_id' => $point->id,
            'price' => 1, 'seller_id' => $buyer->id, 'stock' => 999,
        ])->assertRedirect(route('orders.checkout-result'));

        $order = Order::firstOrFail();
        $this->assertSame($seller->id, $order->seller_id);
        $this->assertSame($buyer->id, $order->buyer_id);
        $this->assertSame('cod', $order->payment_method);
        $this->assertSame(OrderStatus::PendingConfirmation, $order->status);
        $this->assertSame(35000, $order->total);
        $this->assertSame($point->name, $order->meeting_point_name);
        $this->assertSame($point->location_detail, $order->meeting_point_detail);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id, 'product_id' => $product->id,
            'product_title' => $product->title, 'unit_price' => 17500, 'quantity' => 2, 'line_total' => 35000,
        ]);
        $this->assertSame(2, $product->fresh()->stock);
        $this->assertDatabaseMissing('cart_items', ['id' => $item->id]);
        $this->get(route('orders.checkout-result'))->assertOk()->assertSee($order->order_number)->assertSee($seller->name)->assertSee($point->name);
        $this->get(route('orders.show', $order))->assertOk()->assertSee($product->title)->assertSee('17.500');
    }

    public function test_multiple_products_from_one_seller_create_one_order_with_multiple_items(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $first = $this->makeProduct($seller, price: 10000, stock: 2);
        $second = $this->makeProduct($seller, price: 5000, stock: 4);
        $firstItem = $this->putInCart($buyer, $first, 1);
        $secondItem = $this->putInCart($buyer, $second, 2);

        $this->actingAs($buyer)->post(route('checkout.store'), [
            'item_ids' => [$firstItem->id, $secondItem->id], 'meeting_point_id' => $this->makeMeetingPoint()->id,
        ])->assertRedirect(route('orders.checkout-result'));

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_items', 2);
        $this->assertSame(20000, Order::firstOrFail()->total);
        $this->assertSame(1, $first->fresh()->stock);
        $this->assertSame(2, $second->fresh()->stock);
    }

    public function test_checkout_rejects_products_from_different_sellers_without_changes(): void
    {
        $buyer = User::factory()->create();
        $firstSeller = User::factory()->create();
        $secondSeller = User::factory()->create();
        $first = $this->makeProduct($firstSeller, price: 10000, stock: 2);
        $second = $this->makeProduct($secondSeller, price: 15000, stock: 2);
        $firstItem = $this->putInCart($buyer, $first);
        $secondItem = $this->putInCart($buyer, $second);

        $this->actingAs($buyer)->post(route('checkout.store'), [
            'item_ids' => [$firstItem->id, $secondItem->id], 'meeting_point_id' => $this->makeMeetingPoint()->id,
        ])->assertSessionHasErrors('item_ids');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseHas('cart_items', ['id' => $firstItem->id]);
        $this->assertDatabaseHas('cart_items', ['id' => $secondItem->id]);
        $this->assertSame(2, $first->fresh()->stock);
        $this->assertSame(2, $second->fresh()->stock);
    }

    public function test_checkout_rejects_own_product_and_keeps_it_in_cart(): void
    {
        $buyer = User::factory()->create();
        $product = $this->makeProduct($buyer, stock: 2);
        $item = $this->putInCart($buyer, $product);

        $this->actingAs($buyer)->post(route('checkout.store'), [
            'item_ids' => [$item->id], 'meeting_point_id' => $this->makeMeetingPoint()->id,
        ])->assertSessionHasErrors('item_ids');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('cart_items', ['id' => $item->id]);
        $this->assertSame(2, $product->fresh()->stock);
    }

    public function test_checkout_rejects_insufficient_stock_and_keeps_cart_item(): void
    {
        $buyer = User::factory()->create();
        $product = $this->makeProduct(stock: 2);
        $item = $this->putInCart($buyer, $product, 3);

        $this->actingAs($buyer)->post(route('checkout.store'), [
            'item_ids' => [$item->id], 'meeting_point_id' => $this->makeMeetingPoint()->id,
        ])->assertSessionHasErrors('item_ids');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('cart_items', ['id' => $item->id, 'quantity' => 3]);
        $this->assertSame(2, $product->fresh()->stock);
    }

    public function test_checkout_deactivates_product_and_hides_it_when_stock_reaches_zero(): void
    {
        $buyer = User::factory()->create();
        $product = $this->makeProduct(stock: 1);
        $item = $this->putInCart($buyer, $product, 1);

        $this->actingAs($buyer)->post(route('checkout.store'), [
            'item_ids' => [$item->id], 'meeting_point_id' => $this->makeMeetingPoint()->id,
        ])->assertRedirect(route('orders.checkout-result'));

        $freshProduct = $product->fresh();
        $this->assertNotNull($freshProduct);
        $this->assertSame(0, $freshProduct->stock);
        $this->assertSame(ProductStatus::Inactive, $freshProduct->status);
        $this->assertNull($freshProduct->moderated_by);
        $this->actingAs($buyer)->get(route('home'))->assertOk()->assertDontSee($freshProduct->title);
        $this->actingAs($buyer)->get(route('catalog.index'))->assertOk()->assertDontSee($freshProduct->title);
        $this->actingAs($buyer)->get(route('products.buy', $freshProduct))->assertNotFound();
    }

    public function test_checkout_removes_only_selected_cart_items(): void
    {
        $buyer = User::factory()->create();
        $selectedProduct = $this->makeProduct(stock: 2);
        $otherProduct = $this->makeProduct(stock: 2);
        $selected = $this->putInCart($buyer, $selectedProduct);
        $other = $this->putInCart($buyer, $otherProduct);

        $this->actingAs($buyer)->post(route('checkout.store'), [
            'item_ids' => [$selected->id], 'meeting_point_id' => $this->makeMeetingPoint()->id,
        ])->assertRedirect(route('orders.checkout-result'));

        $this->assertDatabaseMissing('cart_items', ['id' => $selected->id]);
        $this->assertDatabaseHas('cart_items', ['id' => $other->id]);
        $this->assertSame(2, $otherProduct->fresh()->stock);
    }

    public function test_inactive_meeting_point_is_rejected_by_backend(): void
    {
        $buyer = User::factory()->create();
        $product = $this->makeProduct(stock: 2);
        $item = $this->putInCart($buyer, $product);
        $point = $this->makeMeetingPoint(isActive: false);

        $this->actingAs($buyer)->post(route('checkout.store'), [
            'item_ids' => [$item->id], 'meeting_point_id' => $point->id,
        ])->assertSessionHasErrors('meeting_point_id');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('cart_items', ['id' => $item->id]);
    }

    public function test_checkout_failure_rolls_back_orders_items_stock_and_cart_changes(): void
    {
        $buyer = User::factory()->create();
        $firstSeller = User::factory()->create();
        $first = $this->makeProduct($firstSeller, stock: 3);
        $second = $this->makeProduct($firstSeller, stock: 3);
        $firstItem = $this->putInCart($buyer, $first, 2);
        $secondItem = $this->putInCart($buyer, $second, 2);
        $point = $this->makeMeetingPoint();
        DB::statement("CREATE TRIGGER reject_test_order_item BEFORE INSERT ON order_items WHEN NEW.product_id = {$second->id} BEGIN SELECT RAISE(ABORT, 'forced checkout failure'); END");
        $this->withoutExceptionHandling();

        try {
            $this->actingAs($buyer)->post(route('checkout.store'), [
                'item_ids' => [$firstItem->id, $secondItem->id], 'meeting_point_id' => $point->id,
            ]);
            $this->fail('Checkout seharusnya gagal saat penyimpanan item pesanan.');
        } catch (Throwable $exception) {
            $this->assertTrue($exception instanceof QueryException || str_contains($exception::class, 'PDOException'));
        }

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertSame(3, $first->fresh()->stock);
        $this->assertSame(3, $second->fresh()->stock);
        $this->assertDatabaseHas('cart_items', ['id' => $firstItem->id]);
        $this->assertDatabaseHas('cart_items', ['id' => $secondItem->id]);
    }

    public function test_repeated_checkout_request_does_not_create_duplicate_orders(): void
    {
        $buyer = User::factory()->create();
        $product = $this->makeProduct(stock: 2);
        $item = $this->putInCart($buyer, $product);
        $payload = ['item_ids' => [$item->id], 'meeting_point_id' => $this->makeMeetingPoint()->id];

        $this->actingAs($buyer)->post(route('checkout.store'), $payload)->assertRedirect(route('orders.checkout-result'));
        $this->post(route('checkout.store'), $payload)->assertSessionHasErrors('item_ids');

        $this->assertDatabaseCount('orders', 1);
        $this->assertSame(1, $product->fresh()->stock);
    }

    public function test_buyer_can_only_view_their_own_orders(): void
    {
        $buyer = User::factory()->create();
        $otherBuyer = User::factory()->create();
        $seller = User::factory()->create();
        $point = $this->makeMeetingPoint();
        $ownOrder = $this->makeOrder($buyer, $seller, $point, 'RLO-OWN-00001');
        $otherOrder = $this->makeOrder($otherBuyer, $seller, $point, 'RLO-OTHER-01');

        $this->actingAs($buyer)->get(route('orders.index'))->assertOk()->assertSee($ownOrder->order_number)->assertDontSee($otherOrder->order_number);
        $this->get(route('orders.show', $ownOrder))->assertOk()->assertSee($ownOrder->order_number);
        $this->get(route('orders.show', $otherOrder))->assertNotFound();
    }

    private function makeProduct(?User $seller = null, int $price = 25000, int $stock = 1): Product
    {
        $seller ??= User::factory()->create();
        $suffix = Str::lower(Str::random(8));
        $category = Category::create(['name' => 'Kategori '.$suffix, 'slug' => 'kategori-'.$suffix, 'is_active' => true]);

        return Product::create([
            'user_id' => $seller->id, 'category_id' => $category->id,
            'title' => 'Produk '.$suffix, 'slug' => 'produk-'.$suffix,
            'description' => 'Produk untuk test checkout COD.', 'price' => $price,
            'condition' => ProductCondition::AsIs, 'stock' => $stock, 'status' => ProductStatus::Active,
        ]);
    }

    private function putInCart(User $buyer, Product $product, int $quantity = 1): CartItem
    {
        $cart = Cart::firstOrCreate(['user_id' => $buyer->id]);

        return $cart->items()->create(['product_id' => $product->id, 'quantity' => $quantity]);
    }

    private function makeMeetingPoint(bool $isActive = true): MeetingPoint
    {
        return MeetingPoint::create([
            'name' => 'Titik '.Str::upper(Str::random(6)), 'location_detail' => 'Area kampus PCR.', 'is_active' => $isActive,
        ]);
    }

    private function makeOrder(User $buyer, User $seller, MeetingPoint $point, string $number): Order
    {
        return Order::create([
            'order_number' => $number, 'buyer_id' => $buyer->id, 'seller_id' => $seller->id,
            'meeting_point_id' => $point->id, 'meeting_point_name' => $point->name,
            'meeting_point_detail' => $point->location_detail, 'subtotal' => 10000, 'total' => 10000,
        ]);
    }
}
