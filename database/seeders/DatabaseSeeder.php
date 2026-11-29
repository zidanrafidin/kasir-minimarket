<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::factory()->create([
            'name' => 'Kasir Utama',
            'email' => 'kasir@minimarket.test',
            'password' => 'password',
        ]);

        $makanan = Category::create([
            'name' => 'Makanan',
            'description' => 'Produk makanan kemasan dan siap saji',
        ]);

        $minuman = Category::create([
            'name' => 'Minuman',
            'description' => 'Minuman kemasan, air mineral, dan lainnya',
        ]);

        $kebutuhanHarian = Category::create([
            'name' => 'Kebutuhan Harian',
            'description' => 'Perlengkapan dan kebutuhan sehari-hari',
        ]);

        $products = [
            ['category_id' => $makanan->id, 'code' => 'MKN001', 'name' => 'Indomie Goreng', 'price' => 3500, 'stock' => 100],
            ['category_id' => $makanan->id, 'code' => 'MKN002', 'name' => 'Roti Tawar', 'price' => 15000, 'stock' => 25],
            ['category_id' => $makanan->id, 'code' => 'MKN003', 'name' => 'Biskuit Cokelat', 'price' => 8000, 'stock' => 40],
            ['category_id' => $makanan->id, 'code' => 'MKN004', 'name' => 'Keripik Kentang', 'price' => 12000, 'stock' => 60],
            ['category_id' => $minuman->id, 'code' => 'MNM001', 'name' => 'Air Mineral 600ml', 'price' => 3000, 'stock' => 200],
            ['category_id' => $minuman->id, 'code' => 'MNM002', 'name' => 'Teh Botol', 'price' => 5000, 'stock' => 80],
            ['category_id' => $minuman->id, 'code' => 'MNM003', 'name' => 'Kopi Sachet', 'price' => 2000, 'stock' => 150],
            ['category_id' => $kebutuhanHarian->id, 'code' => 'KHR001', 'name' => 'Sabun Mandi', 'price' => 6500, 'stock' => 50],
            ['category_id' => $kebutuhanHarian->id, 'code' => 'KHR002', 'name' => 'Pasta Gigi', 'price' => 9000, 'stock' => 35],
            ['category_id' => $kebutuhanHarian->id, 'code' => 'KHR003', 'name' => 'Tisu Gulung', 'price' => 11000, 'stock' => 20],
        ];

        foreach ($products as $product) {
            Product::create($product);
        }
    }
}
