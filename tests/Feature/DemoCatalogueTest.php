<?php

namespace Tests\Feature;

use App\Models\Product;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoCatalogueTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_demo_bar_has_its_own_images_and_details(): void
    {
        $this->seed([CategorySeeder::class, ProductSeeder::class]);

        $products = Product::all();
        $this->assertCount(count(ProductSeeder::BARS), $products);

        foreach ($products as $product) {
            $this->assertFileExists(public_path($product->main_image), $product->name);
            foreach (json_decode($product->images, true) as $image) {
                $this->assertFileExists(public_path($image), $product->name);
            }
            $this->assertNotNull($product->weight_grams);
            $this->assertSame('999.9', $product->purity);
            $this->assertGreaterThanOrEqual(6, count($product->features));
        }

        $this->assertSame(
            $products->count(),
            $products->pluck('main_image')->unique()->count(),
            'Each bar should have its own picture.'
        );
    }
}
