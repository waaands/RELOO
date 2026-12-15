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

    public function test_catalog_route_opens_the_catalog_section_of_the_original_page(): void
    {
        $this->get(route('catalog.index'))->assertRedirect('/#katalog');
    }

    public function test_demo_products_are_seeded_as_database_records(): void
    {
        $this->seed(MarketplaceReferenceSeeder::class);
        $this->seed(MarketplaceDemoSeeder::class);
        $this->seed(MarketplaceDemoSeeder::class);

        $this->assertDatabaseCount('products', 10);
    }
}
