<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\MeetingPoint;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(Request $request): View
    {
        $cart = $request->user()->cart;
        $items = $cart?->items()->with('product.images')->get() ?? collect();

        return view('cart.index', [
            'items' => $items,
            'total' => $items->sum(fn (CartItem $item): int => (int) ($item->product?->price ?? 0) * $item->quantity),
            'meetingPoints' => MeetingPoint::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, Product $product): JsonResponse|RedirectResponse
    {
        $cartCount = DB::transaction(function () use ($request, $product): int {
            $cart = $request->user()->cart()->firstOrCreate([]);
            $lockedCart = Cart::query()->whereKey($cart->getKey())
                ->where('user_id', $request->user()->getKey())->lockForUpdate()->firstOrFail();
            $item = $lockedCart->items()->where('product_id', $product->getKey())->lockForUpdate()->first();
            $lockedProduct = Product::query()->lockForUpdate()->findOrFail($product->getKey());
            $this->ensurePurchasable($lockedProduct, $request);

            $quantity = ($item?->quantity ?? 0) + 1;

            if ($quantity > $lockedProduct->stock) {
                throw ValidationException::withMessages([
                    'product' => 'Jumlah produk di keranjang tidak boleh melebihi stok tersedia.',
                ]);
            }

            if ($item) {
                $item->update(['quantity' => $quantity]);
            } else {
                $lockedCart->items()->create([
                    'product_id' => $lockedProduct->getKey(),
                    'quantity' => 1,
                ]);
            }

            return (int) $lockedCart->items()->sum('quantity');
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Produk berhasil ditambahkan ke keranjang.',
                'data' => ['cart_count' => $cartCount],
                'cart_count' => $cartCount,
            ]);
        }

        return redirect()->route('cart.index')->with('success', 'Produk berhasil ditambahkan ke keranjang.');
    }

    public function update(Request $request, CartItem $cartItem): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $cart = $request->user()->cart;
        abort_unless($cart, 404);
        $ownedItem = $cart->items()->findOrFail($cartItem->getKey());

        DB::transaction(function () use ($request, $cart, $ownedItem, $validated): void {
            $lockedCart = Cart::query()->whereKey($cart->getKey())
                ->where('user_id', $request->user()->getKey())->lockForUpdate()->firstOrFail();
            $item = $lockedCart->items()->whereKey($ownedItem->getKey())->lockForUpdate()->firstOrFail();
            $product = Product::withTrashed()->lockForUpdate()->find($item->product_id);

            if (! $product || ! $product->canBePurchasedBy($request->user())) {
                throw ValidationException::withMessages([
                    'quantity' => 'Produk ini tidak tersedia untuk dibeli. Hapus produk dari keranjang.',
                ]);
            }

            if ($validated['quantity'] > $product->stock) {
                throw ValidationException::withMessages([
                    'quantity' => 'Jumlah tidak boleh melebihi stok tersedia ('.$product->stock.').',
                ]);
            }

            $item->update(['quantity' => $validated['quantity']]);
        });

        if ($request->expectsJson()) {
            $items = $cart->items()->with('product')->get();

            return response()->json([
                'message' => 'Jumlah produk berhasil diperbarui.',
                'data' => [
                    'cart_count' => $items->sum('quantity'),
                    'total' => $items->sum(fn (CartItem $item): int => (int) ($item->product?->price ?? 0) * $item->quantity),
                ],
            ]);
        }

        return redirect()->route('cart.index')->with('success', 'Jumlah produk berhasil diperbarui.');
    }

    public function destroy(Request $request, CartItem $cartItem): JsonResponse|RedirectResponse
    {
        $cartId = $request->user()->cart?->getKey();
        abort_unless($cartId, 404);

        DB::transaction(function () use ($request, $cartId, $cartItem): void {
            $cart = Cart::query()->whereKey($cartId)->where('user_id', $request->user()->getKey())
                ->lockForUpdate()->firstOrFail();
            $cart->items()->whereKey($cartItem->getKey())->lockForUpdate()->firstOrFail()->delete();
        });

        if ($request->expectsJson()) {
            $items = $request->user()->cart->items()->with('product')->get();

            return response()->json([
                'message' => 'Produk dihapus dari keranjang.',
                'data' => [
                    'cart_count' => $items->sum('quantity'),
                    'total' => $items->sum(fn (CartItem $item): int => (int) ($item->product?->price ?? 0) * $item->quantity),
                ],
            ]);
        }

        return redirect()->route('cart.index')->with('success', 'Produk dihapus dari keranjang.');
    }

    private function ensurePurchasable(Product $product, Request $request): void
    {
        if ($product->user_id === $request->user()->getKey()) {
            throw ValidationException::withMessages(['product' => 'Anda tidak dapat membeli produk milik sendiri.']);
        }

        if (! $product->canBePurchasedBy($request->user())) {
            throw ValidationException::withMessages(['product' => 'Produk ini sedang tidak tersedia atau stoknya habis.']);
        }
    }
}
