<?php

namespace Database\Factories;

use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company().' Auto Service',
            'country_code' => 'LV',
            'address' => fake()->address(),
            'registration_number' => null,
            'contact_email' => fake()->companyEmail(),
            'contact_phone' => fake()->numerify('+371 2#######'),
            'approval_status' => 'pending',
            'operational_status' => 'active',
        ];
    }
}
