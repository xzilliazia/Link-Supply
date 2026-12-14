<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['slug' => 'pertanian', 'name' => 'Pertanian', 'icon' => 'wheat'],
            ['slug' => 'perikanan', 'name' => 'Perikanan', 'icon' => 'water'],
            ['slug' => 'bahan-makanan', 'name' => 'Bahan Makanan', 'icon' => 'grocery'],
            ['slug' => 'perkebunan', 'name' => 'Perkebunan', 'icon' => 'potted_plant'],
        ] as $category) {
            Category::query()->updateOrCreate(
                ['slug' => $category['slug']],
                ['name' => $category['name'], 'icon' => $category['icon']],
            );
        }
    }
}
