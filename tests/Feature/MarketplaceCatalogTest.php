<?php

namespace Tests\Feature;

use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\MarketplaceDemoSeeder;
use Database\Seeders\MarketplaceReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class MarketplaceCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_renders_the_original_blade_ui_with_database_products(): void
    {
        $category = Category::create(['name' => 'Elektronik', 'slug' => 'elektronik', 'is_active' => true]);
        $seller = User::factory()->create();
        $product = Product::create([
            'user_id' => $seller->id,
            'category_id' => $category->id,
            'title' => 'Kalkulator Database Test',
            'slug' => Str::slug('Kalkulator Database Test'),
            'description' => 'Produk uji dari database.',
            'price' => 75000,
            'condition' => ProductCondition::RarelyUsed,
            'stock' => 1,
            'status' => ProductStatus::Active,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Kalkulator Database Test', false)
            ->assertSee('function openQV', false)
            ->assertSee('@media(max-width:960px)', false)
            ->assertSee('/login', false)
            ->assertSee('\/products\/'.$product->slug, false)
            ->assertSee('\/products\/'.$product->slug.'\/buy', false)
            ->assertSee('\/products\/'.$product->id.'\/conversations', false)
            ->assertDontSee('href="#"', false)
            ->assertDontSee("Jaket Denim Levi's Vintage Size M", false);

        $this->assertSame(ProductStatus::Active, $product->fresh()->status);
    }

    public function test_catalog_route_renders_a_filtered_server_side_catalog(): void
    {
        $this->get(route('catalog.index'))->assertOk()->assertSee('Katalog barang kampus');
    }

    public function test_seller_can_see_own_product_in_catalog_without_purchase_actions(): void
    {
        $category = Category::create(['name' => 'Barang Baru', 'slug' => 'barang-baru', 'is_active' => true]);
        $seller = User::factory()->create();
        $product = Product::create([
            'user_id' => $seller->id,
            'category_id' => $category->id,
            'title' => 'Produk Milik Sendiri',
            'slug' => 'produk-milik-sendiri',
            'description' => 'Produk uji.',
            'price' => 10000,
            'condition' => ProductCondition::RarelyUsed,
            'stock' => 1,
            'status' => ProductStatus::Active,
        ]);

        $this->actingAs($seller)->get(route('home'))->assertOk()
            ->assertSee('Produk Milik Sendiri')
            ->assertSee('Produk Anda')
            ->assertDontSee(route('products.buy', $product), false)
            ->assertDontSee(route('conversations.start', $product), false);
    }

    public function test_catalog_filters_new_active_categories_and_supports_json_results(): void
    {
        $category = Category::create(['name' => 'Kategori Admin Baru', 'slug' => 'kategori-admin-baru', 'is_active' => true]);
        $seller = User::factory()->create();
        Product::create([
            'user_id' => $seller->id,
            'category_id' => $category->id,
            'title' => 'Barang Kategori Dinamis',
            'slug' => 'barang-kategori-dinamis',
            'description' => 'Produk uji.',
            'price' => 10000,
            'condition' => ProductCondition::RarelyUsed,
            'stock' => 1,
            'status' => ProductStatus::Active,
        ]);

        $response = $this->getJson(route('catalog.index', ['category' => $category->slug]))
            ->assertOk()
            ->assertJsonPath('total', 1);
        $this->assertStringContainsString('Barang Kategori Dinamis', $response->json('html'));
    }

    public function test_demo_products_are_seeded_as_database_records(): void
    {
        $this->seed(MarketplaceReferenceSeeder::class);
        $this->seed(MarketplaceDemoSeeder::class);
        $this->seed(MarketplaceDemoSeeder::class);

        $this->assertDatabaseCount('products', 10);
    }
}
