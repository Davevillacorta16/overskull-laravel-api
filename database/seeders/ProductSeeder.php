<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categoryIds = Category::pluck('id');

        collect(range(1, 20))->each(function () use ($categoryIds) {
            Product::factory()->create([
                'category_id' => $categoryIds->random(),
            ]);
        });
    }
}
