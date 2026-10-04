<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrderAttachmentFactory extends Factory
{
    public function definition(): array
    {
        return ['order_id' => OrderFactory::new(), 'user_id' => User::factory(), 'author_name' => fake()->name(), 'original_name' => 'photo.png', 'mime_type' => 'image/png', 'size' => 100, 'path' => 'order-attachments/'.fake()->uuid().'.png', 'shared_with_client' => false];
    }
}
