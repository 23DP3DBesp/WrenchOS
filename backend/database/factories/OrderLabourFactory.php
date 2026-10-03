<?php

namespace Database\Factories;

use App\Models\OrderLabour;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<OrderLabour> */
class OrderLabourFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => OrderFactory::new(),
            'name' => 'Brake replacement',
            'customer_price' => '85.00',
        ];
    }
}
