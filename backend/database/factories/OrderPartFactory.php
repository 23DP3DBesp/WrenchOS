<?php

namespace Database\Factories;

use App\Models\OrderPart;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<OrderPart> */
class OrderPartFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => OrderFactory::new(),
            'name' => 'Front brake pads',
            'purchase_price' => '62.00',
            'customer_price' => '85.00',
        ];
    }
}
