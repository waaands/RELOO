<?php

namespace App\Http\Controllers;

use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use App\Models\MeetingPoint;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function home(): View
    {
        $products = Product::query()
            ->where('status', ProductStatus::Active->value)
            ->where('stock', '>', 0)
            ->whereHas('category', fn ($query) => $query->where('is_active', true))
            ->when(auth()->id(), fn ($query, $userId) => $query->where('user_id', '!=', $userId))
            ->with(['seller', 'category', 'images'])
            ->latest()
            ->get();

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
            $category = match ($product->category?->slug) {
                'buku-dan-alat-tulis' => 'buku',
                'hobi-dan-olahraga' => 'hobi',
                'kos-dan-rumah-tangga' => 'rt',
                'fashion' => 'branded',
                default => $product->category?->slug,
            };
            $supportedCategories = ['pria', 'wanita', 'sepatu', 'tas', 'elektronik', 'hobi', 'buku', 'rt', 'branded'];
            $minutes = max(0, (int) ($product->created_at?->diffInMinutes(now()) ?? 0));
            $ago = $minutes < 60
                ? $minutes.' menit'
                : ($minutes < 1440 ? (int) floor($minutes / 60).' jam' : (int) floor($minutes / 1440).' hari');

            return [
                'id' => $product->id,
                'url' => route('products.show', $product),
                'buyUrl' => route('products.buy', $product),
                'chatUrl' => route('conversations.start', $product),
                't' => $product->title,
                'cat' => in_array($category, $supportedCategories, true) ? $category : 'branded',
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
        ]);
    }

    public function index(): RedirectResponse
    {
        return redirect('/#katalog');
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
