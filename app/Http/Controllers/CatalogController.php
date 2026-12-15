<?php

namespace App\Http\Controllers;

use App\Enums\ProductStatus;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function home(): BinaryFileResponse
    {
        return response()->file(public_path('reloo-marketplace.html'));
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
