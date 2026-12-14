<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'status' => ['nullable', Rule::in(['all', 'active', 'inactive'])]]);
        $categories = Category::query()->withCount(['products' => fn ($query) => $query->withTrashed()])
            ->when($filters['q'] ?? null, fn ($query, $search) => $query->where(fn ($query) => $query->where('name', 'like', '%'.$search.'%')->orWhere('description', 'like', '%'.$search.'%')))
            ->when(($filters['status'] ?? 'all') !== 'all', fn ($query) => $query->where('is_active', ($filters['status'] ?? 'all') === 'active'))
            ->orderBy('sort_order')->orderBy('name')->paginate(20)->withQueryString();

        return view('admin.categories.index', compact('categories', 'filters'));
    }

    public function create(): View
    {
        return view('admin.categories.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:categories,name'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
        ]);

        DB::transaction(function () use ($request, $validated): void {
            $category = Category::create([...$validated, 'slug' => $this->uniqueSlug($validated['name'])]);
            AdminActivityLog::record($request->user(), 'category.created', 'category', $category->getKey(), $category->name);
        });

        return redirect()->route('admin.categories.index')->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function edit(Category $category): View
    {
        $category->loadCount(['products' => fn ($query) => $query->withTrashed()]);

        return view('admin.categories.edit', compact('category'));
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('categories', 'name')->ignore($category)],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
        ]);

        if ($this->isFallbackCategory($category) && ! (bool) $validated['is_active']) {
            return back()->withErrors(['is_active' => 'Kategori Lainnya harus selalu aktif dan tidak dapat dinonaktifkan.'])->withInput();
        }

        $validated['slug'] = $this->uniqueSlug($validated['name'], $category);

        DB::transaction(function () use ($request, $category, $validated): void {
            $lockedCategory = Category::query()->lockForUpdate()->findOrFail($category->getKey());
            $original = $lockedCategory->only(['name', 'description', 'is_active', 'sort_order']);
            $movedProducts = 0;

            if (! (bool) $validated['is_active']) {
                $fallback = $this->fallbackCategory();
                $movedProducts = Product::withTrashed()
                    ->where('category_id', $lockedCategory->getKey())
                    ->update(['category_id' => $fallback->getKey()]);
            }

            $lockedCategory->update($validated);

            $changes = [];
            if ($original['name'] !== $lockedCategory->name) {
                $changes[] = 'Nama: '.$original['name'].' → '.$lockedCategory->name.'.';
            }
            if ((bool) $original['is_active'] !== (bool) $lockedCategory->is_active) {
                $changes[] = 'Status: '.($original['is_active'] ? 'aktif' : 'nonaktif').' → '.($lockedCategory->is_active ? 'aktif' : 'nonaktif').'.';
            }
            if ((int) $original['sort_order'] !== (int) $lockedCategory->sort_order) {
                $changes[] = 'Urutan: '.$original['sort_order'].' → '.$lockedCategory->sort_order.'.';
            }
            if ($movedProducts > 0) {
                $changes[] = number_format($movedProducts).' produk dipindahkan ke kategori Lainnya.';
            }

            AdminActivityLog::record(
                $request->user(),
                'category.updated',
                'category',
                $lockedCategory->getKey(),
                $lockedCategory->name,
                $changes === [] ? 'Data kategori diperbarui.' : implode(' ', $changes)
            );
        });

        return redirect()->route('admin.categories.index')->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy(Request $request, Category $category): RedirectResponse
    {
        if ($this->isFallbackCategory($category)) {
            return back()->withErrors(['category' => 'Kategori Lainnya tidak dapat dihapus.']);
        }

        try {
            DB::transaction(function () use ($request, $category): void {
                $lockedCategory = Category::query()->lockForUpdate()->findOrFail($category->getKey());
                $fallback = $this->fallbackCategory();

                $movedProducts = Product::withTrashed()
                    ->where('category_id', $lockedCategory->getKey())
                    ->update(['category_id' => $fallback->getKey()]);

                $categoryName = $lockedCategory->name;
                $lockedCategory->delete();

                AdminActivityLog::record(
                    $request->user(),
                    'category.deleted',
                    'category',
                    $lockedCategory->getKey(),
                    $categoryName,
                    'Kategori dihapus. '.number_format($movedProducts).' produk dipindahkan ke kategori Lainnya.'
                );
            });
        } catch (QueryException $exception) {
            if (! in_array($exception->getCode(), ['23000', '23503'], true)) {
                throw $exception;
            }

            return back()->withErrors(['category' => 'Kategori masih memiliki relasi dan tidak dapat dihapus.']);
        }

        return redirect()->route('admin.categories.index')->with('success', 'Kategori berhasil dihapus dan produk terkait dipindahkan ke kategori Lainnya.');
    }

    private function isFallbackCategory(Category $category): bool
    {
        return $category->slug === 'lainnya' || mb_strtolower(trim($category->name)) === 'lainnya';
    }

    private function fallbackCategory(): Category
    {
        return Category::query()->firstOrCreate(
            ['slug' => 'lainnya'],
            [
                'name' => 'Lainnya',
                'description' => 'Kategori bawaan untuk produk tanpa kategori spesifik.',
                'is_active' => true,
                'sort_order' => 9999,
            ]
        );
    }

    private function uniqueSlug(string $name, ?Category $category = null): string
    {
        $base = Str::slug($name) ?: 'kategori';
        $slug = $base;
        $suffix = 2;

        while (Category::query()->where('slug', $slug)->when($category, fn ($query) => $query->whereKeyNot($category->getKey()))->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
