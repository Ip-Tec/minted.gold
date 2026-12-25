<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public const CATEGORIES = [
        'Small Gold Bars' => 'Bars from 1 g to 10 g. A simple way to start buying gold.',
        'Medium Gold Bars' => 'Bars from 20 g to 50 g, including the 1 troy ounce bar.',
        'Large Gold Bars' => 'Bars of 100 g and up, for bigger savings.',
    ];

    public function run(): void
    {
        foreach (self::CATEGORIES as $name => $description) {
            Category::firstOrCreate(['name' => $name], ['description' => $description]);
        }
    }
}
