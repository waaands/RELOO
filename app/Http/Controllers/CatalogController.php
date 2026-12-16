<?php

namespace App\Http\Controllers;

use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\MeetingPoint;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function home(): View
    {
        $products = Product::query()
            ->where('status', ProductStatus::Active->value)
            ->where('stock', '>', 0)
            ->whereHas('category', fn ($query) => $query->where('is_active', true))
            ->with(['seller', 'category', 'images'])
            ->latest()
            ->get();
        $categories = Category::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['name', 'slug']);

        $spots = MeetingPoint::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn (MeetingPoint $point) => [
                'n' => $point->name,
                'r' => $point->description ?: $point->location_detail ?: 'Sepakati lokasi melalui chat.',
                't' => $point->location_detail ?: $point->description ?: 'Pilih tempat ramai di dalam kampus.',
            ])
            ->values();

        if ($spots->isEmpty()) {
            $spots->push([
                'n' => 'Titik Kesepakatan Chat',
                'r' => 'Sepakati lokasi melalui chat.',
                't' => 'Pilih tempat ramai di dalam kampus.',
            ]);
        }

        $conditionScores = [
            ProductCondition::NewWithTag->value => 10,
            ProductCondition::NewWithoutTag->value => 9.5,
            ProductCondition::RarelyUsed->value => 9,
            ProductCondition::WellMaintained->value => 8.5,
            ProductCondition::PoorlyMaintained->value => 7.5,
            ProductCondition::AsIs->value => 6,
        ];
        $colors = ['#C9D6E3', '#D9D2C3', '#E3CFC9', '#E8DDB5', '#CFE0D3', '#EADFD2'];
        $spotIndex = max(0, $spots->count() - 1);
        $demoSpotCount = max(1, min(4, $spots->count()));
        $marketplaceImages = [];
        $marketplaceProducts = $products->values()->map(function (Product $product, int $index) use ($conditionScores, $colors, $spotIndex, $demoSpotCount, &$marketplaceImages): array {
            $image = $product->images->firstWhere('is_primary', true) ?? $product->images->first();
            if ($image) {
                $marketplaceImages[$product->id] = $image->url();
            }

            $isDemo = Str::endsWith($product->seller?->email ?? '', '@reloo.local');
            $isOwner = (int) auth()->id() === (int) $product->user_id;
            $minutes = max(0, (int) ($product->created_at?->diffInMinutes(now()) ?? 0));
            $ago = $minutes < 60
                ? $minutes.' menit'
                : ($minutes < 1440 ? (int) floor($minutes / 60).' jam' : (int) floor($minutes / 1440).' hari');

            return [
                'id' => $product->id,
                'url' => route('products.show', $product),
                'buyUrl' => $isOwner ? null : route('products.buy', $product),
                'chatUrl' => $isOwner ? null : route('conversations.start', $product),
                'isOwner' => $isOwner,
                't' => $product->title,
                'cat' => $product->category?->slug,
                'icon' => self::productIcon($product->title, $product->category?->slug, $product->category?->name),
                'p' => (int) $product->price,
                'c' => $conditionScores[$product->condition->value] ?? 6,
                'nego' => $isDemo && $product->id % 2 === 0,
                'loc' => $isDemo ? $product->id % $demoSpotCount : $spotIndex,
                's' => Str::slug($product->seller?->name ?? 'penjual', '.'),
                'ago' => $ago,
                'bg' => $colors[$index % count($colors)],
            ];
        })->all();

        return view('marketplace', [
            'marketplaceImages' => $marketplaceImages,
            'marketplaceProducts' => $marketplaceProducts,
            'marketplaceSpots' => $spots->all(),
            'marketplaceCategories' => $categories->map(fn (Category $category) => [
                'slug' => $category->slug,
                'name' => $category->name,
                'icon' => self::categoryIcon($category->slug, $category->name),
            ])->all(),
        ]);
    }

    private static function categoryIcon(?string $slug, ?string $name = null): string
    {
        $key = Str::slug($slug ?: $name ?: 'lainnya');

        return match ($key) {
            'elektronik' => 'elektronik',
            'buku-dan-alat-tulis', 'buku' => 'buku',
            'hobi-dan-olahraga', 'hobi' => 'hobi',
            'kos-dan-rumah-tangga', 'rt', 'rumah-tangga' => 'rt',
            'pria' => 'pria',
            'wanita' => 'wanita',
            'sepatu' => 'sepatu',
            'tas' => 'tas',
            'fashion' => 'fashion',
            'branded' => 'branded',
            default => 'lainnya',
        };
    }

    private static function productIcon(string $title, ?string $slug, ?string $name): string
    {
        $title = Str::lower($title);

        // Product names can be more specific than broad categories such as Fashion.
        if (Str::contains($title, ['buku', 'novel', 'komik', 'kalkulator', 'alat tulis'])) {
            return Str::contains($title, ['buku', 'novel', 'komik']) ? 'buku' : 'elektronik';
        }
        if (Str::contains($title, ['sepatu', 'sneakers', 'sandal'])) {
            return 'sepatu';
        }
        if (Str::contains($title, ['rice cooker', 'panci', 'wajan', 'setrika', 'lampu'])) {
            return 'rt';
        }
        if (Str::contains($title, ['gitar', 'bola', 'raket', 'hobi'])) {
            return 'hobi';
        }
        if (Str::contains($title, ['headset', 'earphone', 'laptop', 'mouse', 'charger', 'kalkulator'])) {
            return 'elektronik';
        }
        if (Str::contains($title, ['tas', 'totebag', 'ransel', 'backpack'])) {
            return 'tas';
        }
        if (Str::contains($title, ['kemeja', 'jaket', 'cardigan', 'kaos', 'celana', 'dress', 'rok'])) {
            return 'fashion';
        }

        return self::categoryIcon($slug, $name);
    }

    public function index(Request $request): View|JsonResponse
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'exists:categories,slug'],
            'condition' => ['nullable', Rule::enum(ProductCondition::class)],
            'min_price' => ['nullable', 'integer', 'min:0'],
            'max_price' => ['nullable', 'integer', 'min:0'],
            'verified_only' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::in(['latest', 'cheapest', 'expensive'])],
        ]);
        $categories = Category::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();
        $filters['sort'] ??= 'latest';

        $products = Product::query()
            ->where('status', ProductStatus::Active->value)
            ->where('stock', '>', 0)
            ->whereHas('category', fn ($query) => $query->where('is_active', true))
            ->when($filters['q'] ?? null, fn ($query, $search) => $query->where('title', 'like', '%'.$search.'%'))
            ->when($filters['category'] ?? null, fn ($query, $slug) => $query->whereHas('category', fn ($category) => $category->where('slug', $slug)))
            ->when($filters['condition'] ?? null, fn ($query, $condition) => $query->where('condition', $condition))
            ->when(isset($filters['min_price']), fn ($query) => $query->where('price', '>=', $filters['min_price']))
            ->when(isset($filters['max_price']), fn ($query) => $query->where('price', '<=', $filters['max_price']))
            ->when($filters['verified_only'] ?? false, fn ($query) => $query->whereHas('seller', fn ($seller) => $seller->where('is_active', true)))
            ->with(['seller', 'category', 'images'])
            ->when($filters['sort'] === 'cheapest', fn ($query) => $query->orderBy('price')->orderByDesc('created_at'))
            ->when($filters['sort'] === 'expensive', fn ($query) => $query->orderByDesc('price')->orderByDesc('created_at'))
            ->when($filters['sort'] === 'latest', fn ($query) => $query->latest())
            ->paginate(16)
            ->withQueryString();

        if ($request->expectsJson()) {
            return response()->json([
                'html' => view('catalog._results', compact('products', 'filters', 'categories'))->render(),
                'total' => $products->total(),
            ]);
        }

        return view('catalog.index', [
            'products' => $products,
            'categories' => $categories,
            'conditions' => ProductCondition::cases(),
            'filters' => $filters,
        ]);
    }

    public function show(Request $request, Product $product): View|JsonResponse
    {
        Gate::authorize('view', $product);
        $product->load(['seller', 'category', 'images']);

        if ($request->expectsJson()) {
            $isOwner = (int) $request->user()?->getKey() === (int) $product->user_id;

            return response()->json([
                'data' => [
                    'id' => $product->getKey(),
                    'title' => $product->title,
                    'description' => $product->description,
                    'price' => (int) $product->price,
                    'condition' => $product->condition?->value,
                    'category' => $product->category?->name,
                    'seller' => $product->seller?->name,
                    'images' => $product->images->map(fn ($image) => $image->url())->values(),
                    'is_owner' => $isOwner,
                    'can_purchase' => ! $isOwner && $product->canBePurchasedBy($request->user()),
                ],
            ]);
        }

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
