<?php

namespace Database\Seeders;

use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class MarketplaceDemoSeeder extends Seeder
{
    public function run(): void
    {
        $sellers = [
            'rafli' => User::query()->firstOrCreate(['email' => 'rafli.demo@reloo.local'], [
                'name' => 'Rafli Demo',
                'password' => Str::random(40),
                'role' => 'user',
                'is_active' => true,
            ]),
            'nadia' => User::query()->firstOrCreate(['email' => 'nadia.demo@reloo.local'], [
                'name' => 'Nadia Demo',
                'password' => Str::random(40),
                'role' => 'user',
                'is_active' => true,
            ]),
            'dimas' => User::query()->firstOrCreate(['email' => 'dimas.demo@reloo.local'], [
                'name' => 'Dimas Demo',
                'password' => Str::random(40),
                'role' => 'user',
                'is_active' => true,
            ]),
        ];

        $products = [
            ['Kemeja Flanel Kotak Size M', 'pria', 70000, ProductCondition::RarelyUsed, 'Kemeja flanel bersih dan masih nyaman dipakai.', 'rafli'],
            ['Cardigan Rajut Krem', 'wanita', 80000, ProductCondition::WellMaintained, 'Cardigan rajut warna krem, kondisi terawat.', 'nadia'],
            ['Sneakers Putih Size 41', 'sepatu', 125000, ProductCondition::RarelyUsed, 'Sneakers nyaman untuk kuliah sehari-hari.', 'dimas'],
            ['Totebag Kanvas Kampus', 'tas', 45000, ProductCondition::WellMaintained, 'Totebag kanvas kuat dengan ruang penyimpanan luas.', 'nadia'],
            ['Kalkulator Scientific Casio', 'elektronik', 210000, ProductCondition::NewWithoutTag, 'Kalkulator scientific lengkap dan berfungsi normal.', 'rafli'],
            ['Headset Kabel untuk Kuliah', 'elektronik', 65000, ProductCondition::RarelyUsed, 'Headset dengan mikrofon, cocok untuk kelas daring.', 'dimas'],
            ['Buku Struktur Data Edisi 3', 'buku', 55000, ProductCondition::WellMaintained, 'Buku kuliah dengan halaman lengkap dan rapi.', 'nadia'],
            ['Gitar Akustik Pemula', 'hobi', 350000, ProductCondition::RarelyUsed, 'Gitar akustik untuk latihan, senar masih layak.', 'rafli'],
            ['Rice Cooker Mini 0,6 Liter', 'rt', 90000, ProductCondition::WellMaintained, 'Rice cooker mini, sudah dibersihkan dan siap digunakan.', 'dimas'],
            ['Jaket Denim Biru Size L', 'branded', 150000, ProductCondition::RarelyUsed, 'Jaket denim warna biru dengan kondisi terawat.', 'rafli'],
        ];

        foreach ($products as [$title, $categorySlug, $price, $condition, $description, $sellerKey]) {
            $category = Category::query()->where('slug', $categorySlug)->firstOrFail();

            Product::query()->updateOrCreate(
                ['slug' => 'demo-'.Str::slug($title)],
                [
                    'user_id' => $sellers[$sellerKey]->id,
                    'category_id' => $category->id,
                    'title' => $title,
                    'description' => $description,
                    'price' => $price,
                    'condition' => $condition,
                    'stock' => 1,
                    'status' => ProductStatus::Active,
                ],
            );
        }
    }
}
