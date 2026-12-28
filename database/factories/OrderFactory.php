<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */

     protected $model = Order::class;
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'status' => Order::STATUS_ONGOING,
            'total_amount' => $this->faker->randomFloat(2, 10, 500),
            'order_date' => now(),
            'payment_reference' => 'MG-' . strtoupper(Str::random(16)),
            'paid_at' => now(),
            'delivered_at' => null,
        ];
    }
}
