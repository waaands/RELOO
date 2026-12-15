<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $sellerId = $request->user()->getKey();
        $completedOrders = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.seller_id', $sellerId)
            ->where('orders.status', OrderStatus::Completed->value)
            ->selectRaw('COALESCE(SUM(order_items.quantity), 0) as sold, COALESCE(SUM(order_items.line_total), 0) as revenue')
            ->first();

        return view('products.index', [
            'products' => $request->user()->products()->withTrashed()->with(['category', 'images'])->latest()->paginate(12),
            'sellerStats' => [
                'listings' => $request->user()->products()->count(),
                'sold' => (int) $completedOrders->sold,
                'revenue' => (int) $completedOrders->revenue,
            ],
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Product::class);

        return view('products.create', ['categories' => $this->activeCategories()]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Product::class);
        $request->merge(['stock' => $request->input('stock', 1)]);
        $validated = $request->validate($this->rules(true));
        $images = $request->file('images', []);
        $storedPaths = [];

        try {
            DB::transaction(function () use ($request, $validated, $images, &$storedPaths): Product {
                $product = $request->user()->products()->create([
                    ...$this->productAttributes($validated),
                    'slug' => $this->uniqueSlug($validated['title']),
                    'status' => ProductStatus::Active,
                ]);

                $this->storeImages($product, $images, $storedPaths, true);

                return $product;
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($storedPaths);
            throw $exception;
        }

        return redirect()->route('my-products.index')->with('success', 'Produk berhasil diposting dan tampil di katalog.');
    }

    public function edit(Product $product): View
    {
        Gate::authorize('update', $product);
        $product->load('images');

        return view('products.edit', [
            'product' => $product,
            'categories' => $this->activeCategories(),
            'conditions' => ProductCondition::cases(),
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        Gate::authorize('update', $product);

        if ($this->hasActiveTransaction($product)) {
            return redirect()->route('my-products.index')->with('error', 'Produk masih memiliki transaksi aktif sehingga tidak dapat diubah. Tunggu hingga pesanan selesai atau dibatalkan.');
        }

        $validated = $request->validate($this->rules(false, $product));
        $images = $request->file('images', []);
        $removeIds = array_map('intval', $validated['remove_images'] ?? []);
        $remainingImages = $product->images()->whereNotIn('id', $removeIds)->get();

        if ($remainingImages->isEmpty() && $images === []) {
            return back()->withErrors(['images' => 'Produk harus memiliki minimal satu foto.'])->withInput();
        }

        if (isset($validated['primary_existing']) && in_array((int) $validated['primary_existing'], $removeIds, true)) {
            return back()->withErrors(['primary_existing' => 'Foto utama tidak dapat dihapus. Pilih foto lain sebagai utama.'])->withInput();
        }

        $newPaths = [];
        $deletedPaths = [];

        try {
            DB::transaction(function () use ($product, $validated, $images, $removeIds, &$newPaths, &$deletedPaths): void {
                $attributes = [
                    ...$this->productAttributes($validated),
                    'slug' => $this->uniqueSlug($validated['title'], $product),
                ];

                if ($product->status === ProductStatus::Inactive && $product->moderated_by === null && (int) $validated['stock'] > 0) {
                    $attributes['status'] = ProductStatus::Active;
                }

                $product->update($attributes);

                $removedImages = $product->images()->whereIn('id', $removeIds)->get();
                $deletedPaths = $removedImages->pluck('path')
                    ->filter(fn (string $path): bool => ! ProductImage::isExternalPath($path))
                    ->all();
                $removedImages->each->delete();

                $this->storeImages($product, $images, $newPaths, $images !== []);

                if ($images !== []) {
                    $primaryImage = $product->images()->whereIn('path', $newPaths)->first();
                } elseif (isset($validated['primary_existing'])) {
                    $primaryImage = $product->images()->find($validated['primary_existing']);
                } else {
                    $primaryImage = $product->images()->where('is_primary', true)->first()
                        ?? $product->images()->first();
                }

                $product->images()->update(['is_primary' => false]);
                $primaryImage?->update(['is_primary' => true]);
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($newPaths);
            throw $exception;
        }

        Storage::disk('public')->delete($deletedPaths);

        return redirect()->route('my-products.index')->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        Gate::authorize('delete', $product);

        if ($this->hasActiveTransaction($product)) {
            return redirect()->route('my-products.index')->with('error', 'Produk masih memiliki transaksi aktif sehingga tidak dapat dihapus. Tunggu hingga pesanan selesai atau dibatalkan.');
        }

        if ($product->orderItems()->exists()) {
            $product->delete();

            return redirect()->route('my-products.index')->with('success', 'Produk dihapus dari katalog. Riwayat transaksi tetap tersimpan.');
        }

        $imagePaths = $product->images()->pluck('path')->all();
        $removablePaths = $this->unusedImagePaths($imagePaths, $product->getKey());

        $product->cartItems()->delete();
        $product->forceDelete();

        Storage::disk('public')->delete($removablePaths);

        return redirect()->route('my-products.index')->with('success', 'Produk berhasil dihapus.');
    }

    private function hasActiveTransaction(Product $product): bool
    {
        return $product->orderItems()->whereHas('order', function (Builder $query): void {
            $query->whereIn('status', [
                OrderStatus::PendingConfirmation->value,
                OrderStatus::Confirmed->value,
                OrderStatus::ReadyForHandover->value,
            ]);
        })->exists();
    }

    /**
     * Foto hanya dihapus ketika tidak lagi menempel pada produk mana pun dan bukan tautan eksternal.
     *
     * @param  array<int, string>  $paths
     * @return array<int, string>
     */
    private function unusedImagePaths(array $paths, int $productId): array
    {
        if ($paths === []) {
            return [];
        }

        $stillUsed = ProductImage::query()
            ->whereIn('path', $paths)
            ->where('product_id', '!=', $productId)
            ->pluck('path')
            ->all();

        return array_values(array_filter(
            array_diff($paths, $stillUsed),
            fn (string $path): bool => ! ProductImage::isExternalPath($path),
        ));
    }

    private function activeCategories(): Collection
    {
        return Category::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();
    }

    /** @return array<string, mixed> */
    private function rules(bool $creating, ?Product $product = null): array
    {
        $imageRules = $creating ? ['required', 'array', 'min:1', 'max:8'] : ['nullable', 'array', 'max:8'];
        $imageExists = Rule::exists('product_images', 'id')->where('product_id', $product?->id);

        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:10000'],
            'price' => ['required', 'integer', 'min:1'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('is_active', true)],
            'condition' => ['required', Rule::enum(ProductCondition::class)],
            'stock' => ['required', 'integer', 'min:0', 'max:9999'],
            'images' => $imageRules,
            'images.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => ['integer', $imageExists],
            'primary_existing' => ['nullable', 'integer', $imageExists],
        ];
    }

    /** @param array<string, mixed> $validated
     * @return array<string, mixed>
     */
    private function productAttributes(array $validated): array
    {
        return [
            'title' => $validated['title'],
            'description' => $validated['description'],
            'price' => $validated['price'],
            'category_id' => $validated['category_id'],
            'condition' => $validated['condition'],
            'stock' => $validated['stock'],
        ];
    }

    private function uniqueSlug(string $title, ?Product $product = null): string
    {
        $base = Str::slug($title) ?: 'produk';
        $slug = $base;
        $suffix = 2;

        while (Product::withTrashed()->where('slug', $slug)->when($product, fn ($query) => $query->whereKeyNot($product->getKey()))->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    /** @param array<int, UploadedFile> $images
     * @param  array<int, string>  $storedPaths
     */
    private function storeImages(Product $product, array $images, array &$storedPaths, bool $makeFirstPrimary): void
    {
        $sortOrder = (int) $product->images()->max('sort_order') + 1;

        foreach ($images as $index => $image) {
            $path = $image->storePublicly('products', 'public');

            if (! is_string($path)) {
                throw new RuntimeException('Foto produk gagal disimpan.');
            }

            $storedPaths[] = $path;
            $product->images()->create([
                'path' => $path,
                'sort_order' => $sortOrder + $index,
                'is_primary' => $makeFirstPrimary && $index === 0,
            ]);
        }
    }
}
