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
use App\Models\User;
use App\Services\OrderStatusTransitionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class OrderManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_seller_sees_only_orders_assigned_to_them(): void
    {
        $seller = User::factory()->create();
        $otherSeller = User::factory()->create();
        $buyer = User::factory()->create();
        $ownOrder = $this->makeOrder($buyer, $seller, OrderStatus::PendingConfirmation, withProduct: true);
        $otherOrder = $this->makeOrder($buyer, $otherSeller, OrderStatus::PendingConfirmation, withProduct: true);

        $this->actingAs($seller)->get(route('seller.orders.index'))->assertOk()
            ->assertSee($ownOrder->order_number)->assertDontSee($otherOrder->order_number);
        $this->get(route('seller.orders.show', $ownOrder))->assertOk()->assertSee($ownOrder->items->first()->product_title);
        $this->get(route('seller.orders.show', $otherOrder))->assertNotFound();
    }

    public function test_seller_cannot_update_another_sellers_order(): void
    {
        $seller = User::factory()->create();
        $otherSeller = User::factory()->create();
        $buyer = User::factory()->create();
        $order = $this->makeOrder($buyer, $otherSeller, OrderStatus::PendingConfirmation, withProduct: true);

        $this->actingAs($seller)->patch(route('seller.orders.update-status', $order), ['status' => OrderStatus::Confirmed->value])->assertNotFound();
        $this->assertSame(OrderStatus::PendingConfirmation, $order->fresh()->status);
    }

    public function test_seller_can_confirm_a_pending_order_but_cannot_complete_it(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $order = $this->makeOrder($buyer, $seller, OrderStatus::PendingConfirmation);

        $this->actingAs($seller)->patch(route('seller.orders.update-status', $order), ['status' => OrderStatus::Confirmed->value])
            ->assertRedirect(route('seller.orders.show', $order));
        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->status);
        $this->assertNotNull($order->fresh()->confirmed_at);

        $this->patch(route('seller.orders.update-status', $order), ['status' => OrderStatus::Completed->value])->assertSessionHasErrors('status');
        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->status);
    }

    public function test_seller_can_reject_pending_order_and_restore_stock_only_once(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $order = $this->makeOrder($buyer, $seller, OrderStatus::PendingConfirmation, withProduct: true, productStock: 0, productStatus: ProductStatus::Inactive);
        $product = Product::findOrFail($order->items->first()->product_id);

        $this->actingAs($seller)->patch(route('seller.orders.update-status', $order), ['status' => OrderStatus::Cancelled->value, 'reason' => 'Produk sudah tidak tersedia.'])
            ->assertRedirect(route('seller.orders.show', $order));
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(1, $product->fresh()->stock);
        $this->assertSame(ProductStatus::Active, $product->fresh()->status);
        $this->assertSame('Produk sudah tidak tersedia.', $order->fresh()->cancellation_reason);

        $this->patch(route('seller.orders.update-status', $order), ['status' => OrderStatus::Cancelled->value])->assertSessionHasErrors('reason');
        $this->assertSame(1, $product->fresh()->stock);
    }

    public function test_seller_can_mark_confirmed_order_ready_for_handover(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $order = $this->makeOrder($buyer, $seller, OrderStatus::Confirmed);
        $order->confirmed_at = now();
        $order->save();

        $this->actingAs($seller)->patch(route('seller.orders.update-status', $order), ['status' => OrderStatus::ReadyForHandover->value])
            ->assertRedirect(route('seller.orders.show', $order));

        $this->assertSame(OrderStatus::ReadyForHandover, $order->fresh()->status);
        $this->assertNotNull($order->fresh()->ready_at);
        $this->actingAs($seller)->get(route('seller.orders.show', $order))->assertOk()->assertSee('Siap Diserahkan')->assertDontSee('Tandai Siap Diserahkan');
    }

    public function test_buyer_can_confirm_receipt_of_ready_order_and_status_history_is_shown(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $order = $this->makeOrder($buyer, $seller, OrderStatus::ReadyForHandover, withProduct: true);
        $order->confirmed_at = now()->subHour();
        $order->ready_at = now()->subMinutes(30);
        $order->save();

        $this->actingAs($buyer)->get(route('orders.show', $order))->assertOk()
            ->assertSee('Riwayat Status')->assertSee('Konfirmasi Barang Diterima')->assertSee('COD');
        $this->patch(route('orders.update-status', $order), ['status' => OrderStatus::Completed->value])
            ->assertRedirect(route('orders.show', $order));

        $this->assertSame(OrderStatus::Completed, $order->fresh()->status);
        $this->assertNotNull($order->fresh()->completed_at);
        $this->actingAs($buyer)->get(route('orders.show', $order))->assertOk()->assertDontSee('Konfirmasi Barang Diterima');
    }

    public function test_buyer_cannot_cancel_order_ready_for_handover(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $order = $this->makeOrder($buyer, $seller, OrderStatus::ReadyForHandover);

        $this->actingAs($buyer)->get(route('orders.show', $order))->assertOk()
            ->assertDontSee('data-confirm="Batalkan pesanan ini?', false);
        $this->patch(route('orders.update-status', $order), [
            'status' => OrderStatus::Cancelled->value,
            'reason' => 'Tidak jadi.',
        ])->assertSessionHasErrors('status');

        $this->assertSame(OrderStatus::ReadyForHandover, $order->fresh()->status);
    }

    public function test_buyer_cannot_confirm_or_view_another_buyers_order(): void
    {
        $buyer = User::factory()->create();
        $otherBuyer = User::factory()->create();
        $seller = User::factory()->create();
        $order = $this->makeOrder($otherBuyer, $seller, OrderStatus::ReadyForHandover);

        $this->actingAs($buyer)->get(route('orders.show', $order))->assertNotFound();
        $this->patch(route('orders.update-status', $order), ['status' => OrderStatus::Completed->value])->assertNotFound();
        $this->assertSame(OrderStatus::ReadyForHandover, $order->fresh()->status);
    }

    public function test_buyer_can_cancel_pending_order_and_stock_is_restored(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $order = $this->makeOrder($buyer, $seller, OrderStatus::PendingConfirmation, withProduct: true, productStock: 0, productStatus: ProductStatus::Inactive);
        $product = Product::findOrFail($order->items->first()->product_id);

        $this->actingAs($buyer)->patch(route('orders.update-status', $order), ['status' => OrderStatus::Cancelled->value, 'reason' => 'Beli lain yang lebih murah.'])
            ->assertRedirect(route('orders.show', $order));

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(1, $product->fresh()->stock);
        $this->assertSame(ProductStatus::Active, $product->fresh()->status);
        $this->assertSame('Beli lain yang lebih murah.', $order->fresh()->cancellation_reason);
    }

    public function test_invalid_status_order_and_terminal_statuses_are_rejected(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $pending = $this->makeOrder($buyer, $seller, OrderStatus::PendingConfirmation);

        $this->actingAs($buyer)->patch(route('orders.update-status', $pending), ['status' => OrderStatus::Confirmed->value])->assertSessionHasErrors('status');
        $this->actingAs($seller)->patch(route('seller.orders.update-status', $pending), ['status' => OrderStatus::ReadyForHandover->value])->assertSessionHasErrors('status');

        $completed = $this->makeOrder($buyer, $seller, OrderStatus::Completed);
        $this->actingAs($buyer)->patch(route('orders.update-status', $completed), ['status' => OrderStatus::Cancelled->value])->assertSessionHasErrors('reason');
        $cancelled = $this->makeOrder($buyer, $seller, OrderStatus::Cancelled);
        $this->actingAs($seller)->patch(route('seller.orders.update-status', $cancelled), ['status' => OrderStatus::Confirmed->value])->assertSessionHasErrors('status');

        $this->assertSame(OrderStatus::PendingConfirmation, $pending->fresh()->status);
        $this->assertSame(OrderStatus::Completed, $completed->fresh()->status);
        $this->assertSame(OrderStatus::Cancelled, $cancelled->fresh()->status);
    }

    public function test_admin_can_monitor_orders_across_buyers_and_sellers(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $firstBuyer = User::factory()->create();
        $secondBuyer = User::factory()->create();
        $firstSeller = User::factory()->create();
        $secondSeller = User::factory()->create();
        $first = $this->makeOrder($firstBuyer, $firstSeller, OrderStatus::PendingConfirmation);
        $second = $this->makeOrder($secondBuyer, $secondSeller, OrderStatus::Confirmed);

        $this->actingAs($admin)->get(route('admin.transactions.index'))->assertOk()
            ->assertSee($first->order_number)->assertSee($second->order_number);
        $this->get(route('admin.transactions.show', $first))->assertOk();
        $this->get(route('admin.transactions.show', $second))->assertOk();
    }

    public function test_cancelling_order_restores_stock_for_every_ordered_quantity(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $order = $this->makeOrder($buyer, $seller, OrderStatus::PendingConfirmation, withProduct: true, productStock: 0, productStatus: ProductStatus::Inactive, quantity: 3);
        $product = Product::findOrFail($order->items->first()->product_id);

        $this->actingAs($seller)->patch(route('seller.orders.update-status', $order), ['status' => OrderStatus::Cancelled->value, 'reason' => 'Stok dikembalikan.'])
            ->assertRedirect(route('seller.orders.show', $order));

        $this->assertSame(3, $order->items->first()->quantity);
        $this->assertSame(3, $product->fresh()->stock);
        $this->assertSame(ProductStatus::Active, $product->fresh()->status);
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
    }

    public function test_cancelling_order_does_not_undo_admin_deactivation(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $order = $this->makeOrder($buyer, $seller, OrderStatus::PendingConfirmation, withProduct: true, productStock: 0, productStatus: ProductStatus::Inactive);
        $product = Product::findOrFail($order->items->first()->product_id);
        $product->update([
            'moderated_by' => $admin->id,
            'moderated_at' => now(),
            'moderation_note' => 'Produk dinonaktifkan Admin karena melanggar aturan.',
        ]);

        $this->actingAs($buyer)->patch(route('orders.update-status', $order), ['status' => OrderStatus::Cancelled->value, 'reason' => 'Tidak jadi beli.'])
            ->assertRedirect(route('orders.show', $order));

        $freshProduct = $product->fresh();
        $this->assertSame(1, $freshProduct->stock);
        $this->assertSame(ProductStatus::Inactive, $freshProduct->status);
        $this->assertSame($admin->id, $freshProduct->moderated_by);
        $this->actingAs($buyer)->get(route('catalog.index'))->assertOk()->assertDontSee($freshProduct->title);
    }

    public function test_repeated_buyer_cancel_requests_restore_stock_only_once(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $order = $this->makeOrder($buyer, $seller, OrderStatus::PendingConfirmation, withProduct: true, productStock: 0, productStatus: ProductStatus::Inactive);
        $product = Product::findOrFail($order->items->first()->product_id);

        $this->actingAs($buyer)->patch(route('orders.update-status', $order), ['status' => OrderStatus::Cancelled->value, 'reason' => 'Tidak jadi beli.'])
            ->assertRedirect(route('orders.show', $order));
        $this->assertSame(1, $product->fresh()->stock);

        $this->patch(route('orders.update-status', $order), ['status' => OrderStatus::Cancelled->value])
            ->assertSessionHasErrors('reason');
        $this->assertSame(1, $product->fresh()->stock);
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
    }

    public function test_concurrent_cancel_requests_restore_stock_only_once(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $order = $this->makeOrder($buyer, $seller, OrderStatus::PendingConfirmation, withProduct: true, productStock: 0, productStatus: ProductStatus::Inactive);
        $product = Product::findOrFail($order->items->first()->product_id);

        // Kedua request memuat pesanan pada saat statusnya masih Menunggu Konfirmasi.
        $firstRequest = Order::findOrFail($order->getKey());
        $secondRequest = Order::findOrFail($order->getKey());
        $this->assertSame(OrderStatus::PendingConfirmation, $firstRequest->status);
        $this->assertSame(OrderStatus::PendingConfirmation, $secondRequest->status);

        $transitions = app(OrderStatusTransitionService::class);
        $transitions->transition($firstRequest, $buyer, OrderStatus::Cancelled, 'Dibeli di luar.');

        try {
            $transitions->transition($secondRequest, $buyer, OrderStatus::Cancelled);
            $this->fail('Request pembatalan kedua seharusnya ditolak karena status pesanan sudah berubah.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('status', $exception->errors());
        }

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(1, $product->fresh()->stock);
    }

    public function test_status_history_records_each_transition_in_order(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $order = $this->makeOrder($buyer, $seller, OrderStatus::PendingConfirmation, withProduct: true);

        $this->actingAs($seller)->patch(route('seller.orders.update-status', $order), ['status' => OrderStatus::Confirmed->value]);
        $this->patch(route('seller.orders.update-status', $order), ['status' => OrderStatus::ReadyForHandover->value]);
        $this->actingAs($buyer)->patch(route('orders.update-status', $order), ['status' => OrderStatus::Completed->value]);

        $freshOrder = $order->fresh();
        $this->assertSame(OrderStatus::Completed, $freshOrder->status);
        $this->assertNotNull($freshOrder->confirmed_at);
        $this->assertNotNull($freshOrder->ready_at);
        $this->assertNotNull($freshOrder->completed_at);

        $history = $freshOrder->statusHistory();
        $this->assertSame(
            [OrderStatus::PendingConfirmation, OrderStatus::Confirmed, OrderStatus::ReadyForHandover, OrderStatus::Completed],
            array_column($history, 'status'),
        );
        $this->assertSame(
            [
                $freshOrder->created_at->toDateTimeString(),
                $freshOrder->confirmed_at->toDateTimeString(),
                $freshOrder->ready_at->toDateTimeString(),
                $freshOrder->completed_at->toDateTimeString(),
            ],
            array_map(fn ($at): string => $at->toDateTimeString(), array_column($history, 'at')),
        );
        $this->assertNull($history[0]['reason']);
        $this->assertNull($history[3]['reason']);
    }

    public function test_cancellation_reason_is_recorded_in_the_status_history(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $order = $this->makeOrder($buyer, $seller, OrderStatus::PendingConfirmation, withProduct: true);

        $this->actingAs($buyer)->patch(route('orders.update-status', $order), [
            'status' => OrderStatus::Cancelled->value,
            'reason' => 'Pembeli berubah sebelum penjual memproses.',
        ])->assertRedirect(route('orders.show', $order));

        $freshOrder = $order->fresh();
        $this->assertSame('Pembeli berubah sebelum penjual memproses.', $freshOrder->cancellation_reason);

        $history = $freshOrder->statusHistory();
        $this->assertCount(2, $history);
        $this->assertSame(OrderStatus::PendingConfirmation, $history[0]['status']);
        $this->assertSame(OrderStatus::Cancelled, $history[1]['status']);
        $this->assertSame('Pembeli berubah sebelum penjual memproses.', $history[1]['reason']);

        $this->actingAs($buyer)->get(route('orders.show', $order))->assertOk()
            ->assertSee('Alasan pembatalan:')->assertSee('Pembeli berubah sebelum penjual memproses.');
    }

    public function test_completed_order_cannot_be_cancelled_and_cancelled_order_cannot_be_reprocessed(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $completed = $this->makeOrder($buyer, $seller, OrderStatus::Completed, withProduct: true);
        $cancelled = $this->makeOrder($buyer, $seller, OrderStatus::Cancelled, withProduct: true);

        $this->actingAs($seller)->patch(route('seller.orders.update-status', $completed), ['status' => OrderStatus::Cancelled->value])
            ->assertSessionHasErrors('reason');
        $this->actingAs($buyer)->patch(route('orders.update-status', $cancelled), ['status' => OrderStatus::Cancelled->value])
            ->assertSessionHasErrors('reason');
        $this->actingAs($buyer)->patch(route('orders.update-status', $cancelled), ['status' => OrderStatus::Completed->value])
            ->assertSessionHasErrors('status');
        $this->actingAs($seller)->patch(route('seller.orders.update-status', $cancelled), ['status' => OrderStatus::ReadyForHandover->value])
            ->assertSessionHasErrors('status');

        $this->assertSame(OrderStatus::Completed, $completed->fresh()->status);
        $this->assertSame(OrderStatus::Cancelled, $cancelled->fresh()->status);
    }

    public function test_admin_can_only_monitor_transactions_and_cannot_change_status(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $order = $this->makeOrder($buyer, $seller, OrderStatus::PendingConfirmation, withProduct: true, productStock: 0, productStatus: ProductStatus::Inactive);
        $product = Product::findOrFail($order->items->first()->product_id);

        $this->assertFalse(collect(app('router')->getRoutes()->getRoutesByName())->keys()->contains('admin.transactions.update-status'));

        $this->actingAs($admin)->patch(route('orders.update-status', $order), ['status' => OrderStatus::Cancelled->value])->assertForbidden();
        $this->actingAs($admin)->patch(route('seller.orders.update-status', $order), ['status' => OrderStatus::Confirmed->value])->assertForbidden();

        $this->assertSame(OrderStatus::PendingConfirmation, $order->fresh()->status);
        $this->assertNull($order->fresh()->cancelled_at);
        $this->assertSame(0, $product->fresh()->stock);

        $this->actingAs($admin)->get(route('admin.transactions.show', $order))->assertOk()->assertSee($order->order_number);
    }

    public function test_buyer_can_cancel_confirmed_order(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $order = $this->makeOrder($buyer, $seller, OrderStatus::Confirmed, withProduct: true, productStock: 0, productStatus: ProductStatus::Inactive);
        $order->confirmed_at = now();
        $order->save();
        $product = Product::findOrFail($order->items->first()->product_id);

        $this->actingAs($buyer)->patch(route('orders.update-status', $order), ['status' => OrderStatus::Cancelled->value, 'reason' => 'Batal setelah konfirmasi.'])
            ->assertRedirect(route('orders.show', $order));

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(1, $product->fresh()->stock);
        $this->assertSame('Batal setelah konfirmasi.', $order->fresh()->cancellation_reason);
    }

    public function test_buyer_cannot_cancel_ready_for_handover_order(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $order = $this->makeOrder($buyer, $seller, OrderStatus::ReadyForHandover, withProduct: true, productStock: 0, productStatus: ProductStatus::Inactive);
        $order->confirmed_at = now()->subHour();
        $order->ready_at = now()->subMinutes(30);
        $order->save();
        $product = Product::findOrFail($order->items->first()->product_id);

        $this->actingAs($buyer)->patch(route('orders.update-status', $order), ['status' => OrderStatus::Cancelled->value, 'reason' => 'Barang sudah tidak dibutuhkan.'])
            ->assertSessionHasErrors('status');

        $this->assertSame(OrderStatus::ReadyForHandover, $order->fresh()->status);
        $this->assertSame(0, $product->fresh()->stock);
    }

    public function test_seller_can_cancel_confirmed_order(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $order = $this->makeOrder($buyer, $seller, OrderStatus::Confirmed, withProduct: true, productStock: 0, productStatus: ProductStatus::Inactive);
        $order->confirmed_at = now();
        $order->save();
        $product = Product::findOrFail($order->items->first()->product_id);

        $this->actingAs($seller)->patch(route('seller.orders.update-status', $order), ['status' => OrderStatus::Cancelled->value, 'reason' => 'Stok habis di toko fisik.'])
            ->assertRedirect(route('seller.orders.show', $order));

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(1, $product->fresh()->stock);
        $this->assertSame('Stok habis di toko fisik.', $order->fresh()->cancellation_reason);
    }

    public function test_seller_can_cancel_ready_for_handover_order(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $order = $this->makeOrder($buyer, $seller, OrderStatus::ReadyForHandover, withProduct: true, productStock: 0, productStatus: ProductStatus::Inactive);
        $order->confirmed_at = now()->subHour();
        $order->ready_at = now()->subMinutes(30);
        $order->save();
        $product = Product::findOrFail($order->items->first()->product_id);

        $this->actingAs($seller)->patch(route('seller.orders.update-status', $order), ['status' => OrderStatus::Cancelled->value, 'reason' => 'Produk rusak sebelum diserahkan.'])
            ->assertRedirect(route('seller.orders.show', $order));

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(1, $product->fresh()->stock);
        $this->assertSame('Produk rusak sebelum diserahkan.', $order->fresh()->cancellation_reason);
    }

    public function test_user_other_than_buyer_or_seller_cannot_cancel(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $stranger = User::factory()->create();
        $order = $this->makeOrder($buyer, $seller, OrderStatus::Confirmed, withProduct: true);
        $order->confirmed_at = now();
        $order->save();

        $this->actingAs($stranger)->patch(route('orders.update-status', $order), ['status' => OrderStatus::Cancelled->value, 'reason' => 'Suka suka.'])->assertNotFound();
        $this->actingAs($stranger)->patch(route('seller.orders.update-status', $order), ['status' => OrderStatus::Cancelled->value, 'reason' => 'Suka suka.'])->assertNotFound();
        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->status);
    }

    public function test_cancellation_reason_is_required(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $order = $this->makeOrder($buyer, $seller, OrderStatus::Confirmed, withProduct: true);
        $order->confirmed_at = now();
        $order->save();

        $this->actingAs($buyer)->patch(route('orders.update-status', $order), ['status' => OrderStatus::Cancelled->value])->assertSessionHasErrors('reason');
        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->status);

        $this->actingAs($seller)->patch(route('seller.orders.update-status', $order), ['status' => OrderStatus::Cancelled->value])->assertSessionHasErrors('reason');
        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->status);

        $this->actingAs($buyer)->patch(route('orders.update-status', $order), ['status' => OrderStatus::Cancelled->value, 'reason' => '  '])->assertSessionHasErrors('reason');
        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->status);
    }

    public function test_cancellation_notifies_both_buyer_and_seller(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $order = $this->makeOrder($buyer, $seller, OrderStatus::Confirmed, withProduct: true);
        $order->confirmed_at = now();
        $order->save();

        $this->actingAs($buyer)->patch(route('orders.update-status', $order), ['status' => OrderStatus::Cancelled->value, 'reason' => 'Pembeli batal.']);

        $this->assertDatabaseHas('notifications', [
            'type' => 'App\Notifications\MarketplaceActivityNotification',
            'notifiable_id' => $buyer->id,
            'data->activity' => 'order.cancelled_by_buyer',
        ]);
        $this->assertDatabaseHas('notifications', [
            'type' => 'App\Notifications\MarketplaceActivityNotification',
            'notifiable_id' => $seller->id,
            'data->activity' => 'order.cancelled_by_buyer',
        ]);
    }

    public function test_seller_cancellation_notifies_both_parties(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $order = $this->makeOrder($buyer, $seller, OrderStatus::Confirmed, withProduct: true);
        $order->confirmed_at = now();
        $order->save();

        $this->actingAs($seller)->patch(route('seller.orders.update-status', $order), ['status' => OrderStatus::Cancelled->value, 'reason' => 'Penjual batal.']);

        $this->assertDatabaseHas('notifications', [
            'type' => 'App\Notifications\MarketplaceActivityNotification',
            'notifiable_id' => $buyer->id,
            'data->activity' => 'order.rejected',
        ]);
        $this->assertDatabaseHas('notifications', [
            'type' => 'App\Notifications\MarketplaceActivityNotification',
            'notifiable_id' => $seller->id,
            'data->activity' => 'order.cancelled_by_seller',
        ]);
    }

    private function makeOrder(
        User $buyer,
        User $seller,
        OrderStatus $status,
        bool $withProduct = false,
        int $productStock = 1,
        ProductStatus $productStatus = ProductStatus::Active,
        int $quantity = 1,
    ): Order {
        $meetingPoint = MeetingPoint::create([
            'name' => 'Titik '.Str::upper(Str::random(6)), 'location_detail' => 'Area kampus PCR.', 'is_active' => true,
        ]);
        $order = Order::create([
            'order_number' => 'RLO-'.Str::upper(Str::random(12)),
            'buyer_id' => $buyer->id, 'seller_id' => $seller->id,
            'meeting_point_id' => $meetingPoint->id, 'meeting_point_name' => $meetingPoint->name,
            'meeting_point_detail' => $meetingPoint->location_detail,
            'status' => $status, 'payment_method' => 'cod', 'subtotal' => 24000 * $quantity, 'total' => 24000 * $quantity,
        ]);

        if ($withProduct) {
            $suffix = Str::lower(Str::random(8));
            $category = Category::create(['name' => 'Kategori '.$suffix, 'slug' => 'kategori-'.$suffix, 'is_active' => true]);
            $product = Product::create([
                'user_id' => $seller->id, 'category_id' => $category->id, 'title' => 'Produk '.$suffix,
                'slug' => 'produk-'.$suffix, 'description' => 'Produk untuk test status pesanan.',
                'price' => 24000, 'condition' => ProductCondition::AsIs, 'stock' => $productStock, 'status' => $productStatus,
            ]);
            OrderItem::create([
                'order_id' => $order->id, 'product_id' => $product->id, 'product_title' => $product->title,
                'unit_price' => 24000, 'quantity' => $quantity, 'line_total' => 24000 * $quantity,
            ]);
        }

        return $order->load('items');
    }
}
