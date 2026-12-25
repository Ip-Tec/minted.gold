<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Database\Factories\ProductFactory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Demo catalogue of gold bars. Prices use ProductFactory::DEMO_PRICE_PER_GRAM
 * and are placeholders, not market prices.
 */
class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $bars = [
            // grams, category
            [1, 'Small Gold Bars'],
            [2.5, 'Small Gold Bars'],
            [5, 'Small Gold Bars'],
            [10, 'Small Gold Bars'],
            [20, 'Medium Gold Bars'],
            [31.1, 'Medium Gold Bars'],
            [50, 'Medium Gold Bars'],
            [100, 'Large Gold Bars'],
            [250, 'Large Gold Bars'],
            [1000, 'Large Gold Bars'],
        ];

        foreach ($bars as [$grams, $categoryName]) {
            $category = Category::where('name', $categoryName)->first()
                ?? Category::create(['name' => $categoryName]);

            $name = match (true) {
                $grams == 31.1 => '1 oz Gold Bar (31.1 g)',
                $grams == 1000 => '1 kg Gold Bar',
                default => rtrim(rtrim(number_format($grams, 1), '0'), '.') . 'g Gold Bar',
            };
            $price = round($grams * ProductFactory::DEMO_PRICE_PER_GRAM, 2);

            Product::updateOrCreate(['slug' => Str::slug($name)], [
                'name' => $name,
                'description' => "A {$name} of 999.9 fine gold (24 karat), sealed and delivered to your door.",
                'category_id' => $category->id,
                'price' => $price,
                'slang_price' => round($price * 1.05, 2),
                'main_image' => '/image/gold-bar.svg',
                'images' => [],
                'rating' => 4.5,
                'features' => [
                    'Weight: ' . $grams . ' g',
                    'Purity: 999.9 (24 karat)',
                    'Sealed in a tamper-evident card',
                ],
                'weight_grams' => $grams,
                'purity' => '999.9',
            ]);
        }
    }
}
