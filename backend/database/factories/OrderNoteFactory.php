<?php

namespace Database\Factories;

use App\Models\OrderNote;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<OrderNote> */
class OrderNoteFactory extends Factory
{
    public function definition(): array
    {
        return ['order_id' => OrderFactory::new(), 'user_id' => User::factory(), 'author_name' => 'Workshop mechanic', 'body' => 'Check the oil seal during inspection.'];
    }
}
