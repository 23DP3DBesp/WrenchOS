<?php

namespace Database\Factories;

use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'car' => 'Mercedes-Benz E280',
            'plate' => fake()->bothify('??-####'),
            'customer' => fake()->name(),
            'description' => 'Brake inspection',
            'status' => 'Waiting',
            'price' => 241.50,
        ];
    }
}
