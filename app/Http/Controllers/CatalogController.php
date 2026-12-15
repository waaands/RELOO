<?php

namespace App\Http\Controllers;

use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\MeetingPoint;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function home(): View
    {
        return view('welcome', [
            'categories' => Category::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->limit(8)->get(),
            'meetingPoints' => MeetingPoint::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
            'latestProducts' => Product::query()->where('status', ProductStatus::Active->value)->where('stock', '>', 0)
                ->whereHas('category', fn ($query) => $query->where('is_active', true))
                ->when(auth()->id(), fn ($query, $userId) => $query->where('user_id', '!=', $userId))
                ->with(['seller', 'category', 'images'])->latest()->limit(8)->get(),
        ]);
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', Rule::exists('categories', 'slug')->where('is_active', true)],
            'condition' => ['nullable', Rule::enum(ProductCondition::class)],
            'min_price' => ['nullable', 'integer', 'min:0'],
            'max_price' => ['nullable', 'integer', 'min:0'],
            'size' => ['nullable', 'string', 'max:20'],
            'verified_only' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::in(['latest', 'cheapest', 'expensive'])],
        ]);

        $sort = $filters['sort'] ?? 'latest';

        $products = Product::query()
            ->where('status', ProductStatus::Active->value)
            ->where('stock', '>', 0)
            ->whereHas('category', fn ($query) => $query->where('is_active', true))
            ->when(auth()->id(), fn ($query, $userId) => $query->where('user_id', '!=', $userId))
            ->with(['seller', 'category', 'images'])
            ->when($filters['q'] ?? null, fn ($query, $search) => $query->where('title', 'like', '%'.$search.'%'))
            ->when($filters['category'] ?? null, fn ($query, $slug) => $query->whereHas('category', fn ($categoryQuery) => $categoryQuery->where('slug', $slug)))
            ->when($filters['condition'] ?? null, fn ($query, $condition) => $query->where('condition', $condition))
            ->when(isset($filters['min_price']) && $filters['min_price'] !== null, fn ($query) => $query->where('price', '>=', (int) $filters['min_price']))
            ->when(isset($filters['max_price']) && $filters['max_price'] !== null, fn ($query) => $query->where('price', '<=', (int) $filters['max_price']))
            ->when($filters['size'] ?? null, fn ($query, $size) => $query->where(fn ($sub) => $sub->where('title', 'like', '%'.$size.'%')->orWhere('description', 'like', '%'.$size.'%')))
            ->when(! empty($filters['verified_only']), fn ($query) => $query->whereHas('seller', fn ($sellerQuery) => $sellerQuery->where('is_active', true)))
            ->when($sort === 'cheapest', fn ($query) => $query->orderBy('price')->latest(), fn ($query) => $sort === 'expensive' ? $query->orderByDesc('price')->latest() : $query->latest())
            ->paginate(20)
            ->withQueryString();

        return view('catalog.index', [
            'products' => $products,
            'categories' => Category::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
            'conditions' => ProductCondition::cases(),
            'filters' => $filters,
        ]);
    }

    public function show(Product $product): View
    {
        Gate::authorize('view', $product);
        $product->load(['seller', 'category', 'images']);

        $similarProducts = Product::query()
            ->where('status', ProductStatus::Active->value)
            ->where('stock', '>', 0)
            ->whereKeyNot($product->getKey())
            ->when($product->category_id, fn ($query, $categoryId) => $query->where('category_id', $categoryId))
            ->with(['seller', 'category', 'images'])
            ->latest()
            ->limit(4)
            ->get();

        return view('catalog.show', [
            'product' => $product,
            'similarProducts' => $similarProducts,
        ]);
    }
}
