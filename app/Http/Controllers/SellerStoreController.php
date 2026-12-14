<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\View\View;

class SellerStoreController extends Controller
{
    public function show(User $user): View
    {
        abort_unless($user->is_active, 404);

        $products = Product::query()
            ->where('user_id', $user->getKey())
            ->where('status', ProductStatus::Active->value)
            ->where('stock', '>', 0)
            ->with(['seller', 'category', 'images'])
            ->latest()
            ->paginate(20);

        $completedUnits = OrderItem::query()
            ->whereHas('order', fn ($query) => $query
                ->where('seller_id', $user->getKey())
                ->where('status', OrderStatus::Completed->value))
            ->sum('quantity');

        return view('sellers.show', [
            'seller' => $user,
            'products' => $products,
            'listingCount' => Product::query()->where('user_id', $user->getKey())
                ->where('status', ProductStatus::Active->value)->where('stock', '>', 0)->count(),
            'completedUnits' => (int) $completedUnits,
        ]);
    }
}
