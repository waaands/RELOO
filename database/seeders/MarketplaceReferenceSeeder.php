<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\MeetingPoint;
use Illuminate\Database\Seeder;

class MarketplaceReferenceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            ['name' => 'Elektronik', 'slug' => 'elektronik'],
            ['name' => 'Buku dan Alat Tulis', 'slug' => 'buku-dan-alat-tulis'],
            ['name' => 'Fashion', 'slug' => 'fashion'],
            ['name' => 'Kos dan Rumah Tangga', 'slug' => 'kos-dan-rumah-tangga'],
            ['name' => 'Hobi dan Olahraga', 'slug' => 'hobi-dan-olahraga'],
            ['name' => 'Lainnya', 'slug' => 'lainnya'],
            ['name' => 'Pria', 'slug' => 'pria'],
            ['name' => 'Wanita', 'slug' => 'wanita'],
            ['name' => 'Sepatu', 'slug' => 'sepatu'],
            ['name' => 'Tas', 'slug' => 'tas'],
            ['name' => 'Hobi', 'slug' => 'hobi'],
            ['name' => 'Buku', 'slug' => 'buku'],
            ['name' => 'Rumah Tangga', 'slug' => 'rt'],
            ['name' => 'Branded', 'slug' => 'branded'],
        ];

        foreach ($categories as $sortOrder => $category) {
            Category::updateOrCreate(['slug' => $category['slug']], [
                'name' => $category['name'],
                'is_active' => true,
                'sort_order' => $sortOrder,
            ]);
        }

        $meetingPoints = [
            ['name' => 'Gerbang Utama PCR', 'description' => 'Area terbuka dengan petugas keamanan.', 'location_detail' => 'Area gerbang utama kampus PCR.'],
            ['name' => 'Lobby Gedung Utama PCR', 'description' => 'Cocok untuk memeriksa barang elektronik.', 'location_detail' => 'Lobby gedung utama kampus PCR.'],
            ['name' => 'Area Kantin PCR', 'description' => 'Area ramai di sekitar jam makan.', 'location_detail' => 'Area kantin kampus PCR.'],
            ['name' => 'Perpustakaan PCR', 'description' => 'Area tenang untuk bertemu.', 'location_detail' => 'Area depan perpustakaan kampus PCR.'],
            ['name' => 'Lainnya', 'description' => 'Sepakati tempat melalui chat.', 'location_detail' => 'Lokasi disepakati pembeli dan penjual melalui Chat.'],
        ];

        foreach ($meetingPoints as $sortOrder => $meetingPoint) {
            MeetingPoint::updateOrCreate(['name' => $meetingPoint['name']], [
                ...$meetingPoint,
                'is_active' => true,
                'sort_order' => $sortOrder,
            ]);
        }
    }
}
