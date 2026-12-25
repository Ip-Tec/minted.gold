<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        $products = Product::inRandomOrder()->limit(10)->get();

        Order::factory(10)->create()->each(function (Order $order) use ($products) {
            $total = 0;
            foreach ($products->random(min(3, $products->count())) as $product) {
                $qty = rand(1, 3);
                $order->items()->create([
                    'product_id' => $product->id,
                    'quantity' => $qty,
                    'price' => $product->price,
                ]);
                $total += $qty * $product->price;
            }
            $order->update(['total_amount' => $total]);
        });
    }
}
