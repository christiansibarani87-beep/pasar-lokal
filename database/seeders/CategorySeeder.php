<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Category;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Makanan dan Minuman',
            'Kerajinan Tangan',
            'Fashion Lokal',
            'Pertanian',
            'Oleh-Oleh Daerah'
        ];

        foreach ($categories as $category) {
            Category::firstOrCreate([
                'nama_kategori' => $category
            ]);
        }
    }
}