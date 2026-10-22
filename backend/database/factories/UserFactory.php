<?php

namespace Database\Factories;

use App\Models\Service;
use App\Models\ServiceMembership;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    public function configure(): static
    {
        return $this->afterCreating(function (User $user): void {
            if ($user->role === 'Admin') {
                $user->forceFill(['mfa_enabled_at' => now()])->save();
            }
            $role = match ($user->role) {
                'Admin' => 'service_admin',
                'Mechanic' => 'employee',
                default => null,
            };

            if ($role === null) {
                return;
            }

            $serviceId = request()->attributes->get('service_id') ?? Service::defaultForLegacyWorkspace()->id;
            ServiceMembership::query()->updateOrCreate(
                ['service_id' => $serviceId, 'user_id' => $user->id],
                ['role' => $role, 'status' => $user->is_active ? 'active' : 'suspended', 'joined_at' => now()],
            );
        });
    }

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
