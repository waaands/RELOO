<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Product::class);

        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['all', 'active', 'hidden', 'inactive', 'sold', 'deleted'])],
            'q' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
        ]);

        $status = $filters['status'] ?? 'all';
        $query = Product::query()->withCount('orderItems')->with(['seller', 'category', 'images', 'moderationEvents']);
        $query->when($filters['q'] ?? null, function ($products, string $search): void {
            $products->where(function ($query) use ($search): void {
                $query->where('title', 'like', '%'.$search.'%')
                    ->orWhereHas('seller', fn ($seller) => $seller->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%'));
            });
        });
        $query->when($filters['category_id'] ?? null, fn ($products, int $categoryId) => $products->where('category_id', $categoryId));

        if ($status === 'deleted') {
            $query->onlyTrashed();
        }

        match ($status) {
            'active' => $query->where('status', ProductStatus::Active->value)->where('stock', '>', 0),
            'hidden' => $query->where('status', ProductStatus::Hidden->value),
            'inactive' => $query->where('status', ProductStatus::Inactive->value),
            'sold' => $query->where('stock', 0),
            'deleted' => $query->onlyTrashed(),
            default => null,
        };

        return view('admin.products.index', [
            'products' => $query->latest()->paginate(20)->withQueryString(),
            'statusFilter' => $status,
            'categoryFilter' => $filters['category_id'] ?? null,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function show(Product $product): View
    {
        $product->load(['seller', 'category', 'images', 'moderationEvents.actor'])->loadCount('orderItems');

        return view('admin.products.show', compact('product'));
    }
}
