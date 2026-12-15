<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Conversation;
use App\Models\Order;
use App\Services\ConversationService;
use App\Services\OrderStatusTransitionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderHistoryController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $query = Order::query()->where('buyer_id', $user->getKey())
            ->with(['seller', 'items', 'meetingPoint']);

        $search = $request->input('search');
        if (filled($search)) {
            $query->where(function ($q) use ($search): void {
                $q->where('order_number', 'like', '%'.$search.'%')
                    ->orWhereHas('items', function ($iq) use ($search): void {
                        $iq->where('product_title', 'like', '%'.$search.'%');
                    })
                    ->orWhereHas('seller', function ($sq) use ($search): void {
                        $sq->where('name', 'like', '%'.$search.'%');
                    });
            });
        }

        $status = $request->input('status');
        $selectedStatus = $this->resolveStatus($status);
        if ($selectedStatus !== null) {
            $query->where('status', $selectedStatus);
        }

        $orders = $query->latest()->paginate(10)->withQueryString();

        $stats = [
            'total' => Order::query()->where('buyer_id', $user->getKey())->count(),
            'pending_confirmation' => Order::query()->where('buyer_id', $user->getKey())->where('status', OrderStatus::PendingConfirmation)->count(),
            'confirmed' => Order::query()->where('buyer_id', $user->getKey())->where('status', OrderStatus::Confirmed)->count(),
            'completed' => Order::query()->where('buyer_id', $user->getKey())->where('status', OrderStatus::Completed)->count(),
        ];

        $statusOptions = $this->statusOptions();

        return view('orders.index', compact(
            'orders',
            'stats',
            'search',
            'status',
            'selectedStatus',
            'statusOptions',
        ));
    }

    public function show(Request $request, Order $order): View
    {
        abort_unless((int) $order->buyer_id === (int) $request->user()->getKey(), 404);
        $order->load(['seller', 'items', 'meetingPoint']);

        $canCancel = in_array($order->status, [OrderStatus::PendingConfirmation, OrderStatus::Confirmed], true);

        $seller = $order->seller;
        $conversation = $seller ? Conversation::query()
            ->where('pair_key', Conversation::pairKeyFor((int) $request->user()->getKey(), (int) $seller->getKey()))
            ->first() : null;

        return view('orders.show', compact('order', 'canCancel', 'seller', 'conversation'));
    }

    public function openConversation(Request $request, Order $order, ConversationService $conversations): RedirectResponse
    {
        abort_unless((int) $order->buyer_id === (int) $request->user()->getKey(), 404);

        $seller = $order->seller;
        abort_unless($seller !== null, 404);

        $product = $order->items->first()->product;

        $conversation = $conversations->openForPair($request->user(), $seller, $product);

        return redirect()->route('conversations.show', $conversation);
    }

    public function updateStatus(Request $request, Order $order, OrderStatusTransitionService $transitions): JsonResponse|RedirectResponse
    {
        abort_unless((int) $order->buyer_id === (int) $request->user()->getKey(), 404);
        $validated = $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)],
            'reason' => ['required_if:status,cancelled', 'string', 'max:1000'],
        ]);

        $updatedOrder = $transitions->transition($order, $request->user(), OrderStatus::from($validated['status']), $validated['reason'] ?? null);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Status pesanan berhasil diperbarui.',
                'data' => [
                    'order_id' => $updatedOrder->getKey(),
                    'status' => $updatedOrder->status->value,
                    'status_label' => $updatedOrder->status->label(),
                    'changed_at' => $updatedOrder->updated_at->toIso8601String(),
                    'reason' => $updatedOrder->cancellation_reason,
                ],
            ]);
        }

        return redirect()->route('orders.show', $updatedOrder)->with('success', 'Status pesanan berhasil diperbarui.');
    }

    private function resolveStatus(?string $status): ?OrderStatus
    {
        return match ($status) {
            'pending_confirmation' => OrderStatus::PendingConfirmation,
            'confirmed' => OrderStatus::Confirmed,
            'ready_for_handover' => OrderStatus::ReadyForHandover,
            'completed' => OrderStatus::Completed,
            'cancelled' => OrderStatus::Cancelled,
            default => null,
        };
    }

    private function statusOptions(): array
    {
        return [
            ['value' => null, 'label' => 'Semua'],
            ['value' => OrderStatus::PendingConfirmation->value, 'label' => 'Menunggu Konfirmasi'],
            ['value' => OrderStatus::Confirmed->value, 'label' => 'Diproses'],
            ['value' => OrderStatus::ReadyForHandover->value, 'label' => 'Siap Diserahkan'],
            ['value' => OrderStatus::Completed->value, 'label' => 'Selesai'],
            ['value' => OrderStatus::Cancelled->value, 'label' => 'Dibatalkan'],
        ];
    }
}
