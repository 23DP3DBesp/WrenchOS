<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\OrderLabour;
use App\Models\OrderPart;
use App\Models\User;
use App\Models\Vehicle;
use Database\Factories\OrderFactory;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guests_cannot_access_private_routes(): void
    {
        foreach (['orders', 'vehicles', 'clients', 'users', 'portal', 'auth/me'] as $path) {
            $this->getJson('/api/'.$path)->assertUnauthorized();
        }
        $this->postJson('/api/orders', [])->assertUnauthorized();
    }

    public function test_session_login_and_logout(): void
    {
        $user = User::factory()->create(['role' => 'Mechanic', 'password' => Hash::make('WorkshopTest123')]);
        $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'WorkshopTest123', 'role' => 'Admin'])->assertOk()->assertJsonPath('role', 'Mechanic')->assertJsonMissingPath('password');
        $this->assertAuthenticatedAs($user, 'web');
        $this->getJson('/api/auth/me')->assertOk()->assertJsonPath('id', $user->id);
        $this->postJson('/api/auth/logout')->assertNoContent();
        $this->assertGuest('web');
    }

    public function test_invalid_credentials_are_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/auth/login', ['email' => 'unknown@example.test', 'password' => 'wrong'])->assertUnprocessable();
        }
        $this->postJson('/api/auth/login', ['email' => 'unknown@example.test', 'password' => 'wrong'])->assertStatus(429);
        $this->assertGuest();
    }

    public function test_clients_cannot_access_staff_data(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'User']));
        foreach (['orders', 'vehicles', 'clients', 'users'] as $path) {
            $this->getJson('/api/'.$path)->assertForbidden();
        }
        $order = OrderFactory::new()->create();
        $this->getJson('/api/orders/'.$order->id)->assertForbidden();
        $this->postJson('/api/orders/'.$order->id.'/parts', [])->assertForbidden();
        $this->patchJson('/api/orders/'.$order->id.'/status', ['status' => 'Completed'])->assertForbidden();
        $this->getJson('/api/portal')->assertExactJson([]);
    }

    public function test_mechanics_cannot_create_accounts(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'Mechanic']));
        $this->getJson('/api/orders')->assertOk();
        $this->getJson('/api/users')->assertForbidden();
        $this->postJson('/api/users', ['role' => 'Admin'])->assertForbidden();
    }

    public function test_admin_creates_client_with_hashed_password(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'Admin']));
        $client = Client::factory()->create();
        $data = ['name' => 'Client account', 'email' => 'OWNER@example.test', 'password' => 'SecureClient123', 'role' => 'User', 'client_id' => $client->id];
        $response = $this->postJson('/api/users', $data)->assertCreated()->assertJsonPath('email', 'owner@example.test')->assertJsonPath('client_id', $client->id)->assertJsonMissingPath('password');
        $this->assertTrue(Hash::check($data['password'], User::findOrFail($response->json('id'))->password));
        $this->getJson('/api/users')->assertOk()->assertJsonMissingPath('data.0.password');
        $this->postJson('/api/users', [...$data, 'email' => 'other@example.test'])->assertUnprocessable()->assertJsonValidationErrors('client_id');
    }

    public function test_invalid_accounts_are_rejected(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'Admin']));
        $data = ['name' => 'Test', 'email' => 'test@example.test', 'password' => 'SecurePassword123', 'role' => 'User'];
        $this->postJson('/api/users', $data)->assertUnprocessable()->assertJsonValidationErrors('client_id');
        $this->postJson('/api/users', [...$data, 'role' => 'Owner'])->assertUnprocessable()->assertJsonValidationErrors('role');
        $this->postJson('/api/users', [...$data, 'role' => 'Mechanic', 'password' => 'short'])->assertUnprocessable()->assertJsonValidationErrors('password');
    }

    public function test_portal_excludes_other_clients_and_internal_information(): void
    {
        $client = Client::factory()->create();
        $other = Client::factory()->create();
        $vehicle = Vehicle::factory()->create(['client_id' => $client->id]);
        $order = OrderFactory::new()->create(['vehicle_id' => $vehicle->id, 'client_id' => $client->id, 'description' => 'Private internal note']);
        OrderPart::factory()->create(['order_id' => $order->id, 'purchase_price' => '11.25', 'customer_price' => '20.00', 'note' => 'Private part note']);
        OrderLabour::factory()->create(['order_id' => $order->id, 'note' => 'Private work note']);
        OrderFactory::new()->create(['vehicle_id' => $vehicle->id, 'client_id' => $other->id]);
        Vehicle::factory()->create(['client_id' => $other->id]);
        $this->actingAs(User::factory()->create(['role' => 'User', 'client_id' => $client->id]));
        $response = $this->getJson('/api/portal')->assertOk()->assertJsonCount(1)->assertJsonCount(1, '0.orders')->assertJsonPath('0.orders.0.id', $order->id)->assertJsonPath('0.orders.0.parts.0.customer_price', '20.00');
        foreach (['purchase_price', 'margin', 'Private internal note', 'Private part note', 'Private work note', 'password'] as $private) {
            $this->assertStringNotContainsString($private, $response->getContent());
        }
    }

    public function test_unknown_role_is_denied(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'Unknown']));
        foreach (['orders', 'users', 'portal'] as $path) {
            $this->getJson('/api/'.$path)->assertForbidden();
        }
    }

    public function test_first_admin_command_creates_an_account(): void
    {
        $this->artisan('wrench:admin', ['email' => 'admin-command@example.test'])
            ->expectsQuestion('Name', 'Workshop admin')
            ->expectsQuestion('Password (12+ characters, letters and numbers)', 'AdminPassword123')
            ->expectsQuestion('Confirm password', 'AdminPassword123')
            ->assertSuccessful();
        $user = User::where('email', 'admin-command@example.test')->firstOrFail();
        $this->assertSame('Admin', $user->role);
        $this->assertTrue(Hash::check('AdminPassword123', $user->password));
    }
}
