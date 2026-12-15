<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\ConversationService;
use App\Services\OrderStatusTransitionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SellerOrderController extends Controller
{
    public function index(Request $request): View
    {
        $orders = Order::query()->where('seller_id', $request->user()->getKey())
            ->with(['buyer', 'items.product.images', 'meetingPoint'])->latest()->paginate(10);

        return view('orders.seller-index', compact('orders'));
    }

    public function show(Request $request, Order $order): View
    {
        abort_unless((int) $order->seller_id === (int) $request->user()->getKey(), 404);
        $order->load(['buyer', 'items', 'meetingPoint']);

        return view('orders.seller-show', compact('order'));
    }

    public function openConversation(Request $request, Order $order, ConversationService $conversations): RedirectResponse
    {
        abort_unless((int) $order->seller_id === (int) $request->user()->getKey(), 404);

        $buyer = $order->buyer;
        abort_unless($buyer !== null && $buyer->is_active, 404);

        $product = $order->items()->with('product')->first()?->product;
        // Keep the canonical buyer/seller orientation so the existing room is reused.
        $conversation = $conversations->openForPair($buyer, $request->user(), $product);

        return redirect()->route('conversations.show', $conversation);
    }

    public function updateStatus(Request $request, Order $order, OrderStatusTransitionService $transitions): JsonResponse|RedirectResponse
    {
        abort_unless((int) $order->seller_id === (int) $request->user()->getKey(), 404);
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

        return redirect()->route('seller.orders.show', $updatedOrder)->with('success', 'Status pesanan berhasil diperbarui.');
    }
}
