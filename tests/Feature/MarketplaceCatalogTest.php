<?php

namespace Tests\Feature;

use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class MarketplaceCatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_homepage_shows_eight_latest_products_and_the_requested_shortcuts(): void
    {
        $seller = User::factory()->create();
        $category = $this->makeCategory();
        $products = collect(range(1, 10))->map(function (int $number) use ($seller, $category): Product {
            $product = $this->makeProduct($seller, $category, 'Produk Beranda '.$number);
            $product->forceFill(['created_at' => now()->addSeconds($number)])->save();

            return $product;
        });

        $response = $this->get(route('home'))->assertOk()
            ->assertSee('href="'.route('my-products.create').'"', false)
            ->assertSee('>Jual Barang</a>', false)
            ->assertSee('href="'.route('catalog.index').'"', false)
            ->assertSee('>Lihat Produk</a>', false)
            ->assertSee('Jelajahi kategori')
            ->assertSee('Kategori Uji')
            ->assertDontSee('Semua produk')
            ->assertDontSee('Lihat katalog');

        $content = $response->getContent();
        $this->assertSame(8, substr_count($content, 'class="product-card-link"'));
        $this->assertStringContainsString('>'.$products->last()->title.'</span>', $content);
        $this->assertStringNotContainsString('>'.$products->first()->title.'</span>', $content);
    }

    public function test_catalog_shows_at_most_twenty_products_and_preserves_filters_in_pagination(): void
    {
        $seller = User::factory()->create();
        $category = $this->makeCategory('Perlengkapan PCR', 'perlengkapan-pcr');
        $matchingProducts = collect(range(1, 22))->map(function (int $number) use ($seller, $category): Product {
            $product = $this->makeProduct(
                $seller,
                $category,
                'Barang Demo '.str_pad((string) $number, 2, '0', STR_PAD_LEFT),
            );
            $product->forceFill(['created_at' => now()->addSeconds($number)])->save();

            return $product;
        });
        $this->makeProduct($seller, $this->makeCategory('Kategori Lain', 'kategori-lain'), 'Barang Tidak Cocok');

        $filters = [
            'q' => 'Barang Demo',
            'category' => $category->slug,
            'condition' => ProductCondition::AsIs->value,
        ];
        $firstPage = $this->get(route('catalog.index', $filters))->assertOk();
        $firstContent = $firstPage->getContent();
        $this->assertStringContainsString('row-cols-lg-4', $firstContent);
        $this->assertStringContainsString('page=2', $firstContent);
        $this->assertStringContainsString('q=Barang%20Demo', $firstContent);
        $this->assertStringContainsString('category='.$category->slug, $firstContent);
        $this->assertStringContainsString('condition='.ProductCondition::AsIs->value, $firstContent);
        $this->assertStringContainsString('Barang Demo 22', $firstContent);
        $this->assertStringNotContainsString('Barang Demo 02', $firstContent);

        $this->assertSame(20, substr_count($firstPage->getContent(), 'class="product-card-link"'));

        $secondPage = $this->get(route('catalog.index', [...$filters, 'page' => 2]))->assertOk();
        $secondContent = $secondPage->getContent();
        $this->assertStringContainsString('Barang Demo 02', $secondContent);
        $this->assertStringContainsString('Barang Demo 01', $secondContent);
        $this->assertStringNotContainsString('Barang Demo 22', $secondContent);
        $this->assertStringNotContainsString('Barang Tidak Cocok', $secondContent);

        $this->assertSame(2, substr_count($secondPage->getContent(), 'class="product-card-link"'));
        $this->assertSame(22, $matchingProducts->count());
    }

    private function makeCategory(string $name = 'Kategori Uji', string $slug = 'kategori-uji'): Category
    {
        return Category::create(['name' => $name, 'slug' => $slug, 'is_active' => true]);
    }

    private function makeProduct(User $seller, Category $category, string $title): Product
    {
        return Product::create([
            'user_id' => $seller->id,
            'category_id' => $category->id,
            'title' => $title,
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(6)),
            'description' => 'Produk untuk pengujian katalog marketplace.',
            'price' => 25000,
            'condition' => ProductCondition::AsIs,
            'stock' => 1,
            'status' => ProductStatus::Active,
        ]);
    }
}
