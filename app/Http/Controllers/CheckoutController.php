<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Models\Cart;
use App\Models\MeetingPoint;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Services\OrderNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function store(Request $request, OrderNotificationService $notifications): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'item_ids' => ['required_without:product_id', 'array', 'min:1'],
            'item_ids.*' => ['required', 'integer', 'distinct'],
            'product_id' => ['required_without:item_ids', 'nullable', 'integer', 'exists:products,id'],
            'quantity' => ['required_with:product_id', 'nullable', 'integer', 'min:1'],
            'meeting_point_id' => ['required', 'integer', Rule::exists('meeting_points', 'id')->where('is_active', true)],
        ]);

        if ($request->filled('item_ids') && $request->filled('product_id')) {
            throw ValidationException::withMessages(['item_ids' => 'Pilih checkout keranjang atau checkout langsung, bukan keduanya.']);
        }

        $orderId = DB::transaction(function () use ($request, $validated, $notifications): int {
            $buyer = $request->user();
            $cart = null;
            $items = collect();

            if (! empty($validated['item_ids'])) {
                $cart = Cart::query()->where('user_id', $buyer->getKey())->lockForUpdate()->first();

                if (! $cart) {
                    throw ValidationException::withMessages(['item_ids' => 'Keranjang Anda sudah kosong.']);
                }

                $selectedIds = array_map('intval', $validated['item_ids']);
                $items = $cart->items()->whereIn('id', $selectedIds)->orderBy('id')->lockForUpdate()->get();

                if ($items->count() !== count($selectedIds)) {
                    throw ValidationException::withMessages(['item_ids' => 'Sebagian pilihan sudah tidak ada di keranjang. Muat ulang halaman.']);
                }
            }

            $meetingPoint = MeetingPoint::query()->where('is_active', true)->lockForUpdate()->find($validated['meeting_point_id']);

            if (! $meetingPoint) {
                throw ValidationException::withMessages(['meeting_point_id' => 'Titik pertemuan tidak lagi aktif. Pilih titik lain.']);
            }

            $productIds = ! empty($validated['product_id'])
                ? [(int) $validated['product_id']]
                : $items->pluck('product_id')->all();
            $products = Product::withTrashed()->whereIn('id', $productIds)
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            $checkoutLines = ! empty($validated['product_id'])
                ? collect([(object) ['product_id' => (int) $validated['product_id'], 'quantity' => (int) $validated['quantity']]])
                : $items;

            foreach ($checkoutLines as $item) {
                $product = $products->get($item->product_id);

                if (! $product || $product->trashed() || $product->status !== ProductStatus::Active) {
                    throw ValidationException::withMessages(['item_ids' => 'Produk yang dipilih sudah tidak aktif atau tidak tersedia. Muat ulang keranjang.']);
                }

                if ((int) $product->user_id === (int) $buyer->getKey()) {
                    throw ValidationException::withMessages(['item_ids' => 'Keranjang berisi produk milik Anda sendiri yang tidak dapat dibeli.']);
                }

                if ($product->stock < 1 || $item->quantity > $product->stock) {
                    throw ValidationException::withMessages(['item_ids' => 'Stok salah satu produk tidak mencukupi. Perbarui jumlah di keranjang.']);
                }
            }

            $sellerIds = $checkoutLines->map(fn ($item): int => (int) $products->get($item->product_id)->user_id)->unique();

            if ($sellerIds->count() !== 1) {
                throw ValidationException::withMessages(['item_ids' => 'Pilih produk dari satu penjual saja. Selesaikan pesanan penjual lain secara terpisah.']);
            }

            $sellerId = $sellerIds->first();
            $subtotal = $checkoutLines->sum(fn ($item): int => (int) $products->get($item->product_id)->price * $item->quantity);
            $order = Order::create([
                'order_number' => $this->newOrderNumber(),
                'buyer_id' => $buyer->getKey(),
                'seller_id' => $sellerId,
                'meeting_point_id' => $meetingPoint->getKey(),
                'meeting_point_name' => $meetingPoint->name,
                'meeting_point_detail' => $meetingPoint->location_detail,
                'status' => OrderStatus::PendingConfirmation,
                'payment_method' => 'cod',
                'subtotal' => $subtotal,
                'total' => $subtotal,
            ]);

            foreach ($checkoutLines as $item) {
                /** @var Product $product */
                $product = $products->get($item->product_id);
                $unitPrice = (int) $product->price;

                OrderItem::create([
                    'order_id' => $order->getKey(),
                    'product_id' => $product->getKey(),
                    'product_title' => $product->title,
                    'unit_price' => $unitPrice,
                    'quantity' => $item->quantity,
                    'line_total' => $unitPrice * $item->quantity,
                ]);

                $product->stock = (int) $product->stock - $item->quantity;
                if ($product->stock === 0) {
                    $product->status = ProductStatus::Inactive;
                    $product->moderated_by = null;
                }
                $product->save();
            }

            if ($cart) {
                $cart->items()->whereIn('id', $items->modelKeys())->delete();
            }

            $notifications->orderCreated($order->load('seller'), $buyer);

            return (int) $order->getKey();
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Pesanan berhasil dibuat.',
                'data' => ['order_id' => $orderId, 'url' => route('orders.show', $orderId)],
            ], 201);
        }

        return redirect()->route('orders.checkout-result')->with('checkout_order_ids', [$orderId]);
    }

    public function direct(Request $request, Product $product): View
    {
        abort_unless($product->canBePurchasedBy($request->user()), 404);

        return view('orders.direct-checkout', [
            'product' => $product->load(['seller', 'category', 'images']),
            'meetingPoints' => MeetingPoint::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function result(Request $request): View|RedirectResponse
    {
        $orderIds = $request->session()->get('checkout_order_ids', []);
        if (! is_array($orderIds) || $orderIds === []) {
            return redirect()->route('orders.index');
        }

        $orders = Order::query()->where('buyer_id', $request->user()->getKey())
            ->whereIn('id', $orderIds)->with(['seller', 'items', 'meetingPoint'])->latest()->get();

        if ($orders->isEmpty()) {
            return redirect()->route('orders.index');
        }

        return view('orders.checkout-result', compact('orders'));
    }

    private function newOrderNumber(): string
    {
        do {
            $number = 'RLO-'.now()->format('ymd').'-'.Str::upper(Str::random(8));
        } while (Order::query()->where('order_number', $number)->exists());

        return $number;
    }
}
