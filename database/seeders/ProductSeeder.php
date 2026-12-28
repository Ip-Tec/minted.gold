<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Database\Factories\ProductFactory;
use Illuminate\Database\Seeder;

/**
 * Demo catalogue of gold bars with their own images (public/image/bars).
 *
 * Everything here is demo data: prices use ProductFactory::DEMO_PRICE_PER_GRAM
 * (not a market price), sizes are approximate, and "Minted Gold" is shown as
 * the maker rather than any real refiner.
 */
class ProductSeeder extends Seeder
{
    public const BARS = [
        // slug, name, grams, category, size (mm, approx.), type, image file prefix
        ['1g-gold-bar', '1g Gold Bar', 1, 'Small Gold Bars', '15 x 9 x 0.7', 'minted', '1g'],
        ['2-5g-gold-bar', '2.5g Gold Bar', 2.5, 'Small Gold Bars', '19 x 11 x 0.8', 'minted', '2-5g'],
        ['5g-gold-bar', '5g Gold Bar', 5, 'Small Gold Bars', '23 x 14 x 0.9', 'minted', '5g'],
        ['10g-gold-bar', '10g Gold Bar', 10, 'Small Gold Bars', '31 x 18 x 1.0', 'minted', '10g'],
        ['20g-gold-bar', '20g Gold Bar', 20, 'Medium Gold Bars', '37 x 22 x 1.3', 'minted', '20g'],
        ['1-oz-gold-bar-311-g', '1 oz Gold Bar (31.1 g)', 31.1, 'Medium Gold Bars', '41 x 24 x 1.7', 'minted', '1oz'],
        ['50g-gold-bar', '50g Gold Bar', 50, 'Medium Gold Bars', '46 x 27 x 2.2', 'minted', '50g'],
        ['100g-gold-bar', '100g Gold Bar', 100, 'Large Gold Bars', '55 x 31 x 3.1', 'minted', '100g'],
        ['250g-gold-bar', '250g Gold Bar', 250, 'Large Gold Bars', '76 x 38 x 7', 'cast', '250g'],
        ['1-kg-gold-bar', '1 kg Gold Bar', 1000, 'Large Gold Bars', '116 x 52 x 9', 'cast', '1kg'],
    ];

    public function run(): void
    {
        foreach (self::BARS as [$slug, $name, $grams, $categoryName, $size, $type, $image]) {
            $category = Category::where('name', $categoryName)->first()
                ?? Category::create(['name' => $categoryName]);

            $price = round($grams * ProductFactory::DEMO_PRICE_PER_GRAM, 2);
            $isCast = $type === 'cast';
            $style = $isCast
                ? 'a cast bar, poured into a mould for a classic, slightly rough finish'
                : 'a minted bar, struck for a smooth mirror finish';
            $packaging = $isCast
                ? 'Comes in a padded presentation box with its card of details'
                : 'Sealed in a tamper-evident card showing weight, purity and serial number';

            Product::updateOrCreate(['slug' => $slug], [
                'name' => $name,
                'description' => "{$name} in 999.9 fine gold (24 karat), {$style}. "
                    . "Each bar carries a serial number and is checked for weight before it is packed. "
                    . 'We deliver in plain packaging to your door anywhere in Nigeria, '
                    . 'and you can follow the order from your account. (Demo listing: details and price are examples.)',
                'category_id' => $category->id,
                'price' => $price,
                'slang_price' => round($price * 1.05, 2),
                'main_image' => "/image/bars/{$image}-front.svg",
                'images' => [
                    "/image/bars/{$image}-front.svg",
                    "/image/bars/{$image}-back.svg",
                ],
                'rating' => 4.5,
                'features' => [
                    "Weight: {$grams} g",
                    'Purity: 999.9 fine gold (24 karat)',
                    "Size: about {$size} mm",
                    'Finish: ' . ($isCast ? 'cast bar' : 'minted bar'),
                    'Maker: Minted Gold (demo)',
                    'Assay: weight and purity checked before packing (demo data, no real certificate)',
                    $packaging,
                    'Delivery: to your door within Nigeria, paid with Paystack',
                ],
                'weight_grams' => $grams,
                'purity' => '999.9',
                'refiner' => 'Minted Gold (demo)',
            ]);
        }
    }
}
