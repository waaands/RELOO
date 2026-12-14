<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use App\Notifications\MarketplaceActivityNotification;

class OrderNotificationService
{
    public function orderCreated(Order $order, User $buyer): void
    {
        $order->seller->notify(MarketplaceActivityNotification::forOrderActivity(
            'order.created',
            'Pesanan baru',
            'Pesanan '.$order->order_number.' menunggu konfirmasi Anda.',
            route('seller.orders.show', $order),
            $order,
            $buyer,
        ));

        $this->send($buyer, $buyer, $order, 'order.created_by_buyer', 'Pesanan berhasil dibuat', "Pesanan {$order->order_number} berhasil dibuat dan menunggu konfirmasi penjual.", 'orders.show');
    }

    public function statusChanged(Order $order, User $actor): void
    {
        $buyer = $order->buyer;
        $seller = $order->seller;
        $number = $order->order_number;

        if ($order->status === OrderStatus::Confirmed) {
            $this->send($buyer, $actor, $order, 'order.confirmed', 'Pesanan dikonfirmasi', "Penjual mengonfirmasi pesanan {$number}.", 'orders.show');

            return;
        }

        if ($order->status === OrderStatus::ReadyForHandover) {
            $this->send($buyer, $actor, $order, 'order.ready_for_handover', 'Pesanan siap diserahkan', "Pesanan {$number} siap diserahkan di titik pertemuan.", 'orders.show');

            return;
        }

        if ($order->status === OrderStatus::Completed) {
            $this->send($buyer, $actor, $order, 'order.completed', 'Pesanan selesai', "Pesanan {$number} telah selesai.", 'orders.show');
            $this->send($seller, $actor, $order, 'order.completed', 'Pesanan selesai', "Pesanan {$number} telah selesai.", 'seller.orders.show');

            return;
        }

        if ($order->status !== OrderStatus::Cancelled) {
            return;
        }

        if ($actor->isAdminOperator()) {
            $this->send($buyer, $actor, $order, 'order.cancelled_by_admin', 'Pesanan dibatalkan', "Admin membatalkan pesanan {$number}.", 'orders.show');
            $this->send($seller, $actor, $order, 'order.cancelled_by_admin', 'Pesanan dibatalkan', "Admin membatalkan pesanan {$number}.", 'seller.orders.show');

            return;
        }

        if ((int) $actor->getKey() === (int) $order->seller_id) {
            $this->send($buyer, $actor, $order, 'order.rejected', 'Pesanan ditolak', "Penjual membatalkan pesanan {$number}.", 'orders.show');
            $this->send($seller, $actor, $order, 'order.cancelled_by_seller', 'Pesanan dibatalkan', "Anda membatalkan pesanan {$number}.", 'seller.orders.show');

            return;
        }

        $this->send($buyer, $actor, $order, 'order.cancelled_by_buyer', 'Pesanan dibatalkan', "Anda membatalkan pesanan {$number}.", 'orders.show');
        $this->send($seller, $actor, $order, 'order.cancelled_by_buyer', 'Pesanan dibatalkan', "Pembeli membatalkan pesanan {$number}.", 'seller.orders.show');
    }

    private function send(
        User $recipient,
        User $actor,
        Order $order,
        string $activity,
        string $title,
        string $message,
        string $routeName,
    ): void {
        $recipient->notify(MarketplaceActivityNotification::forOrderActivity(
            $activity,
            $title,
            $message,
            route($routeName, $order),
            $order,
            $actor,
        ));
    }
}
