<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function payload(): array
    {
        return ['name' => 'New client', 'email' => 'NEW@example.test', 'password' => 'StrongPassword123', 'password_confirmation' => 'StrongPassword123'];
    }

    public function test_registration_creates_client_session_without_privilege_escalation(): void
    {
        $existing = Client::factory()->create(['email' => 'new@example.test']);
        $response = $this->postJson('/api/auth/register', [...$this->payload(), 'role' => 'Admin', 'client_id' => $existing->id])->assertCreated()->assertJsonPath('role', 'User')->assertJsonPath('email', 'new@example.test')->assertJsonMissingPath('password');
        $user = User::findOrFail($response->json('id'));
        $this->assertNotSame($existing->id, $user->client_id);
        $this->assertTrue(Hash::check('StrongPassword123', $user->password));
        $this->assertAuthenticatedAs($user, 'web');
        $this->getJson('/api/portal')->assertOk()->assertExactJson([]);
        $this->getJson('/api/orders')->assertForbidden();
        $this->assertDatabaseHas('clients', ['id' => $user->client_id, 'email' => 'new@example.test', 'name' => 'New client']);
    }

    public function test_confirmation_and_password_validation_prevent_partial_records(): void
    {
        $this->postJson('/api/auth/register', [...$this->payload(), 'password_confirmation' => 'Different123'])->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->postJson('/api/auth/register', [...$this->payload(), 'password' => 'short', 'password_confirmation' => 'short'])->assertUnprocessable();
        $this->postJson('/api/auth/register', [...$this->payload(), 'name' => '', 'email' => 'invalid'])->assertUnprocessable()->assertJsonValidationErrors(['name', 'email']);
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('clients', 0);
        $this->assertGuest();
    }

    public function test_duplicate_email_does_not_create_client(): void
    {
        User::factory()->create(['email' => 'new@example.test']);
        $this->postJson('/api/auth/register', $this->payload())->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->assertDatabaseCount('clients', 0);
        $this->assertGuest();
    }

    public function test_registration_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/auth/register', [])->assertUnprocessable();
        }
        $this->postJson('/api/auth/register', [])->assertStatus(429);
    }

    public function test_signed_in_user_cannot_create_another_account_through_registration(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'Mechanic']));
        $this->postJson('/api/auth/register', $this->payload())->assertStatus(409);
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('clients',0);
    }
}
