<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'customizations' => ['title' => 'Sample Design - Sample Product'],
            'quantity' => 1,
            'unit_price' => 300.00,
            'print_cost' => 150.00,
            'artist_profit' => 100.00,
            'platform_cut' => 40.00,
            'platform_fixed_fee' => 10.00,
        ];
    }
}
