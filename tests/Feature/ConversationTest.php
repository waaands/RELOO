<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Conversation;
use App\Models\MeetingPoint;
use App\Models\Message;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ConversationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_discussed_products_are_shown_in_the_single_pair_conversation(): void
    {
        $buyer = User::factory()->create(['role' => UserRole::User]);
        $seller = User::factory()->create(['role' => UserRole::User]);
        $firstProduct = $this->makeProduct($seller, 15000);
        $secondProduct = $this->makeProduct($seller, 25000);
        ProductImage::create([
            'product_id' => $secondProduct->id, 'path' => 'product-images/konteks-kedua.jpg',
            'sort_order' => 1, 'is_primary' => true,
        ]);

        $firstResponse = $this->actingAs($buyer)
            ->post(route('conversations.start', $firstProduct));
        $conversation = Conversation::sole();
        $firstResponse->assertRedirect(route('conversations.show', $conversation));

        $this->actingAs($buyer)->post(route('conversations.start', $secondProduct))
            ->assertRedirect(route('conversations.show', $conversation));
        $this->assertSame(1, Conversation::count(), 'Discussing another product must not duplicate the pair conversation.');

        $response = $this->actingAs($buyer)->get(route('conversations.show', $conversation));

        $response->assertOk()
            ->assertSee($seller->name)
            ->assertSee($firstProduct->title)
            ->assertSee($secondProduct->title)
            ->assertSee('Rp15.000')
            ->assertSee('Rp25.000')
            ->assertSee('product-images/konteks-kedua.jpg')
            ->assertSee(route('products.show', $firstProduct), false)
            ->assertSee(route('products.show', $secondProduct), false)
            ->assertSee('data-context-key="'.$firstProduct->id.'"', false)
            ->assertSee('data-context-key="'.$secondProduct->id.'"', false)
            ->assertViewHas('selectedProductContextKey', $secondProduct->id);

        $this->actingAs($buyer)
            ->get(route('conversations.show', ['conversation' => $conversation, 'context' => $firstProduct->id]))
            ->assertOk()
            ->assertViewHas('selectedProductContextKey', $firstProduct->id);

        $this->actingAs($buyer)
            ->get(route('conversations.show', ['conversation' => $conversation, 'context' => 999999]))
            ->assertOk()
            ->assertViewHas('selectedProductContextKey', $secondProduct->id);
    }

    public function test_legacy_conversation_without_context_messages_still_shows_its_product(): void
    {
        $buyer = User::factory()->create(['role' => UserRole::User]);
        $seller = User::factory()->create(['role' => UserRole::User]);
        $product = $this->makeProduct($seller, 30000);
        $conversation = Conversation::create([
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
            'product_id' => $product->id,
            'product_name_snapshot' => $product->title,
        ]);

        $this->actingAs($buyer)->get(route('conversations.show', $conversation))
            ->assertOk()
            ->assertSee($product->title)
            ->assertSee('Rp30.000')
            ->assertDontSee('data-context-key=')
            ->assertViewHas('selectedProductContextKey', $product->id);
    }

    public function test_conversation_without_any_product_context_renders_no_product_strip(): void
    {
        $buyer = User::factory()->create(['role' => UserRole::User]);
        $seller = User::factory()->create(['role' => UserRole::User]);
        $conversation = Conversation::create([
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
        ]);

        $this->actingAs($buyer)->get(route('conversations.show', $conversation))
            ->assertOk()
            ->assertDontSee('reloo-chat-product-context')
            ->assertViewHas('productContexts', []);
    }

    public function test_removed_product_context_falls_back_to_its_snapshot_name(): void
    {
        $buyer = User::factory()->create(['role' => UserRole::User]);
        $seller = User::factory()->create(['role' => UserRole::User]);
        $product = $this->makeProduct($seller, 45000);

        $this->actingAs($buyer)->post(route('conversations.start', $product));
        $conversation = Conversation::sole();

        $product->delete();
        $this->assertSoftDeleted($product);

        $response = $this->actingAs($buyer)->get(route('conversations.show', $conversation));

        $response->assertOk()
            ->assertSee($product->title)
            ->assertSee('Tidak tersedia')
            ->assertDontSee(route('products.show', $product), false);

        $contexts = $response->viewData('productContexts');
        $this->assertCount(1, $contexts);
        $this->assertFalse($contexts[0]['is_available']);
        $this->assertSame($product->title, $contexts[0]['name']);
    }

    public function test_messages_can_still_be_sent_and_non_participants_cannot_open_the_room(): void
    {
        $buyer = User::factory()->create(['role' => UserRole::User]);
        $seller = User::factory()->create(['role' => UserRole::User]);
        $outsider = User::factory()->create(['role' => UserRole::User]);
        $product = $this->makeProduct($seller, 10000);

        $this->actingAs($buyer)->post(route('conversations.start', $product));
        $conversation = Conversation::sole();

        $this->actingAs($outsider)->get(route('conversations.show', $conversation))->assertNotFound();

        $this->actingAs($buyer)
            ->post(route('conversations.messages.store', $conversation), ['body' => 'Halo kak, apakah masih tersedia?'])
            ->assertRedirect(route('conversations.show', $conversation).'#chat-bottom');

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'sender_id' => $buyer->id,
            'body' => 'Halo kak, apakah masih tersedia?',
        ]);

        $this->actingAs($seller)->get(route('conversations.show', $conversation))
            ->assertOk()
            ->assertSee('Halo kak, apakah masih tersedia?')
            ->assertSee($product->title);
    }

    public function test_new_messages_are_stored_in_utc_and_rendered_in_wib(): void
    {
        $this->travelTo(Carbon::parse('2026-12-13 22:39:30', 'Asia/Jakarta'));

        $buyer = User::factory()->create(['role' => UserRole::User]);
        $seller = User::factory()->create(['role' => UserRole::User]);
        $conversation = Conversation::create([
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
        ]);

        $this->actingAs($buyer)
            ->post(route('conversations.messages.store', $conversation), ['body' => 'Pesan waktu WIB'])
            ->assertRedirect(route('conversations.show', $conversation).'#chat-bottom');

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'body' => 'Pesan waktu WIB',
            'created_at' => '2026-12-13 15:39:30',
        ]);

        $this->actingAs($buyer)->get(route('conversations.show', $conversation))
            ->assertOk()
            ->assertSee('Pesan waktu WIB')
            ->assertSee('22:39')
            ->assertSee('datetime="2026-12-13T22:39:30+07:00"', false)
            ->assertSee('Terkirim');
    }

    public function test_legacy_utc_messages_are_rendered_in_wib_without_mutating_the_row(): void
    {
        $buyer = User::factory()->create(['role' => UserRole::User]);
        $seller = User::factory()->create(['role' => UserRole::User]);
        $conversation = Conversation::create([
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
        ]);

        $messageId = DB::table('messages')->insertGetId([
            'conversation_id' => $conversation->id,
            'sender_id' => $seller->id,
            'type' => 'text',
            'body' => 'Pesan lama dalam UTC',
            'created_at' => '2026-12-13 15:39:15',
            'updated_at' => '2026-12-13 15:39:15',
        ]);

        $this->actingAs($buyer)->get(route('conversations.show', $conversation))
            ->assertOk()
            ->assertSee('Pesan lama dalam UTC')
            ->assertSee('22:39')
            ->assertDontSee('15:39')
            ->assertSee('datetime="2026-12-13T22:39:15+07:00"', false);

        $this->actingAs($buyer)->get(route('conversations.index'))
            ->assertOk()
            ->assertSee('13/12 22:39');

        $this->actingAs($buyer)->get(route('conversations.show', $conversation))
            ->assertOk()
            ->assertSee('22:39')
            ->assertDontSee('15:39');

        $this->assertDatabaseHas('messages', [
            'id' => $messageId,
            'created_at' => '2026-12-13 15:39:15',
        ]);
    }

    public function test_polling_and_reload_keep_the_wib_time_and_read_status_consistent(): void
    {
        $buyer = User::factory()->create(['role' => UserRole::User]);
        $seller = User::factory()->create(['role' => UserRole::User]);
        $conversation = Conversation::create([
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
        ]);

        $this->travelTo(Carbon::parse('2026-12-13 22:39:30', 'Asia/Jakarta'));
        $this->actingAs($buyer)
            ->post(route('conversations.messages.store', $conversation), ['body' => 'Pesan untuk dibaca'])
            ->assertRedirect(route('conversations.show', $conversation).'#chat-bottom');

        $message = Message::where('body', 'Pesan untuk dibaca')->sole();
        $this->assertSame('2026-12-13 15:39:30', $message->created_at->toDateTimeString());

        $this->actingAs($buyer)->get(route('conversations.updates', ['conversation' => $conversation, 'after' => 0]))
            ->assertOk()
            ->assertSee('Pesan untuk dibaca')
            ->assertSee('22:39')
            ->assertSee('Terkirim');

        $this->travelTo(Carbon::parse('2026-12-13 22:41:00', 'Asia/Jakarta'));
        $this->actingAs($seller)->get(route('conversations.show', $conversation))
            ->assertOk()
            ->assertSee('Pesan untuk dibaca')
            ->assertSee('22:39');

        $this->actingAs($buyer)->get(route('conversations.updates', ['conversation' => $conversation, 'after' => 0]))
            ->assertOk()
            ->assertSee('22:39')
            ->assertSee('Dibaca');

        $this->actingAs($buyer)->get(route('conversations.show', $conversation))
            ->assertOk()
            ->assertSee('22:39')
            ->assertSee('Dibaca');

        $this->assertSame('2026-12-13 15:39:30', $message->fresh()->created_at->toDateTimeString());
    }

    public function test_order_pages_use_the_shared_current_color_icons_instead_of_inline_bootstrap_svgs(): void
    {
        $buyer = User::factory()->create(['role' => UserRole::User]);
        $seller = User::factory()->create(['role' => UserRole::User]);
        $order = $this->makeOrder($buyer, $seller);

        TestResponse::fromBaseResponse($this->actingAs($buyer)->get(route('orders.index'))->baseResponse)
            ->assertOk()
            ->assertDontSee('bi bi-chat')
            ->assertSee('Chat Penjual');

        $this->actingAs($buyer)->get(route('orders.show', $order))
            ->assertOk()
            ->assertDontSee('bi bi-arrow-left')
            ->assertDontSee('bi bi-chat')
            ->assertSee('Kembali ke Pesanan Saya')
            ->assertSee('Chat Penjual');
    }

    private function makeProduct(User $seller, int $price): Product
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
            'description' => 'Produk untuk pengujian konteks percakapan.',
            'price' => $price,
            'condition' => ProductCondition::AsIs,
            'stock' => 5,
            'status' => ProductStatus::Active,
        ]);
    }

    private function makeOrder(User $buyer, User $seller): Order
    {
        $meetingPoint = MeetingPoint::create([
            'name' => 'Titik '.Str::upper(Str::random(6)),
            'location_detail' => 'Area kampus PCR.',
            'is_active' => true,
        ]);
        $order = Order::create([
            'order_number' => 'RLO-'.Str::upper(Str::random(12)),
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
            'meeting_point_id' => $meetingPoint->id,
            'meeting_point_name' => $meetingPoint->name,
            'meeting_point_detail' => $meetingPoint->location_detail,
            'status' => OrderStatus::PendingConfirmation,
            'payment_method' => 'cod',
            'subtotal' => 24000,
            'total' => 24000,
        ]);
        $product = $this->makeProduct($seller, 24000);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_title' => $product->title,
            'unit_price' => 24000,
            'quantity' => 1,
            'line_total' => 24000,
        ]);

        return $order->load('items');
    }
}
