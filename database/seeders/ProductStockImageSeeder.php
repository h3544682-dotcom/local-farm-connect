<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ProductCategory;
use App\Models\ProductStockImage;

class ProductStockImageSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            'Tomatoes' => [
                ['path' => 'stock_images/seed/tomatoes_1.jpg', 'alt' => 'Ripe red tomatoes'],
                ['path' => 'stock_images/seed/tomatoes_2.jpg', 'alt' => 'Basket of tomatoes'],
            ],
            'Maize' => [
                ['path' => 'stock_images/seed/maize_1.jpg', 'alt' => 'Fresh yellow maize'],
            ],
            'Milk' => [
                ['path' => 'stock_images/seed/milk_1.jpg', 'alt' => 'Fresh farm milk'],
            ],
            'Eggs' => [
                ['path' => 'stock_images/seed/eggs_1.jpg', 'alt' => 'Local poultry eggs'],
            ],
        ];

        foreach ($data as $catName => $images) {
            $category = ProductCategory::where('name', $catName)->first();
            if ($category) {
                foreach ($images as $img) {
                    ProductStockImage::create([
                        'category_id' => $category->id,
                        'file_path' => $img['path'],
                        'thumbnail_path' => $img['path'],
                        'alt_text' => $img['alt'],
                    ]);
                }
            }
        }
    }
}
