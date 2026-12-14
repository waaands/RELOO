<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderStatusTransitionService
{
    public function __construct(private readonly OrderNotificationService $notifications) {}

    public function transition(Order $order, User $actor, OrderStatus $target, ?string $reason = null): Order
    {
        return DB::transaction(function () use ($order, $actor, $target, $reason): Order {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->getKey());
            $isBuyer = (int) $lockedOrder->buyer_id === (int) $actor->getKey();
            $isSeller = (int) $lockedOrder->seller_id === (int) $actor->getKey();
            abort_unless($isBuyer || $isSeller, 404);

            $allowed = $isBuyer
                ? match ($lockedOrder->status) {
                    OrderStatus::PendingConfirmation => [OrderStatus::Cancelled],
                    OrderStatus::Confirmed => [OrderStatus::Cancelled],
                    OrderStatus::ReadyForHandover => [OrderStatus::Cancelled, OrderStatus::Completed],
                    default => [],
                }
            : match ($lockedOrder->status) {
                OrderStatus::PendingConfirmation => [OrderStatus::Confirmed, OrderStatus::Cancelled],
                OrderStatus::Confirmed => [OrderStatus::ReadyForHandover, OrderStatus::Cancelled],
                OrderStatus::ReadyForHandover => [OrderStatus::Cancelled],
                default => [],
            };

            if (! in_array($target, $allowed, true)) {
                throw ValidationException::withMessages(['status' => 'Perubahan status tersebut tidak diizinkan. Muat ulang detail pesanan.']);
            }

            if ($target === OrderStatus::Cancelled) {
                if (blank($reason)) {
                    throw ValidationException::withMessages(['reason' => 'Alasan pembatalan wajib diisi.']);
                }
                $this->restoreStock($lockedOrder);
                $lockedOrder->cancelled_at = now();
                $lockedOrder->cancellation_reason = $reason;
            } elseif ($target === OrderStatus::Confirmed) {
                $lockedOrder->confirmed_at = now();
            } elseif ($target === OrderStatus::ReadyForHandover) {
                $lockedOrder->ready_at = now();
            } elseif ($target === OrderStatus::Completed) {
                $lockedOrder->completed_at = now();
            }

            $lockedOrder->status = $target;
            $lockedOrder->save();
            $this->notifications->statusChanged($lockedOrder->load(['buyer', 'seller']), $actor);

            return $lockedOrder;
        });
    }

    private function restoreStock(Order $order): void
    {
        $quantities = $order->items()->whereNotNull('product_id')
            ->selectRaw('product_id, SUM(quantity) as quantity')
            ->groupBy('product_id')->orderBy('product_id')->get();
        $products = Product::withTrashed()->whereIn('id', $quantities->pluck('product_id'))
            ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

        foreach ($quantities as $entry) {
            $product = $products->get($entry->product_id);
            if (! $product) {
                continue;
            }

            $stockBeforeRestore = (int) $product->stock;
            $product->increment('stock', (int) $entry->quantity);

            // Pengembalian stok hanya mengaktifkan kembali produk yang nonaktif karena stok habis,
            // bukan produk yang dinonaktifkan Admin (ProductController::update memakai aturan yang sama).
            if ($stockBeforeRestore === 0 && $product->status === ProductStatus::Inactive && $product->moderated_by === null) {
                $product->update(['status' => ProductStatus::Active]);
            }
        }
    }
}
