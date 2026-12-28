<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Product>
 */
class ProductFactory extends Factory
{
    protected $model = \App\Models\Product::class;

    /** Demo price per gram in naira; not a real market price. */
    public const DEMO_PRICE_PER_GRAM = 150000;

    public function definition(): array
    {
        $grams = $this->faker->randomElement([1, 2.5, 5, 10, 20, 31.1, 50, 100]);
        $price = round($grams * self::DEMO_PRICE_PER_GRAM, 2);
        $name = rtrim(rtrim(number_format($grams, 1), '0'), '.') . 'g Gold Bar';

        return [
            'name' => $name,
            'description' => $this->faker->paragraph,
            'category_id' => Category::factory(),
            'price' => $price,
            'slang_price' => round($price * 1.05, 2),
            'rating' => 4.5,
            'slug' => Str::slug($name . '-' . Str::random(6)),
            'main_image' => '/image/gold-bar.svg',
            'images' => [],
            'features' => ['Sealed in a tamper-evident card'],
            'weight_grams' => $grams,
            'purity' => '999.9',
            'refiner' => null,
        ];
    }
}
