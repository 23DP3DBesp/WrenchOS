<?php

namespace Database\Factories;

use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vehicle>
 */
class VehicleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'make' => 'Mercedes-Benz',
            'model' => 'E280',
            'year' => 2006,
            'plate' => fake()->bothify('??-####'),
            'vin' => strtoupper(fake()->unique()->bothify('WDB##############')),
            'mileage' => 284120,
            'fuel' => 'Diesel',
        ];
    }
}
