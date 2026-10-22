<?php

namespace Database\Factories;

use App\Models\Service;
use App\Models\ServiceMembership;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServiceMembership>
 */
class ServiceMembershipFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'service_id' => Service::factory(),
            'user_id' => User::factory(),
            'role' => 'employee',
            'status' => 'active',
            'joined_at' => now(),
        ];
    }
}
