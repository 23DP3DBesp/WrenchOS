<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use App\Models\Vehicle;
use Database\Factories\OrderFactory;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ClientLinkAndSearchTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_can_link_existing_account_and_portal_remains_private(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);
        $user = User::factory()->create(['role' => 'User']);
        $client = Client::factory()->create();
        $car = Vehicle::factory()->create(['client_id' => $client->id]);
        Vehicle::factory()->create();
        $this->actingAs($user)->getJson('/api/portal')->assertExactJson([]);
        $this->actingAs($admin)->patchJson('/api/users/'.$user->id, ['client_id' => $client->id])->assertOk()->assertJsonPath('client_id', $client->id);
        $this->assertDatabaseHas('users', ['id' => $user->id, 'client_id' => $client->id]);
        $this->actingAs($user->fresh())->getJson('/api/portal')->assertJsonCount(1)->assertJsonPath('0.id', $car->id);
        $this->actingAs($admin)->patchJson('/api/users/'.$user->id, ['client_id' => null])->assertOk();
        $this->actingAs($user->fresh())->getJson('/api/portal')->assertExactJson([]);
    }

    public function test_link_cannot_be_claimed_by_client_or_mechanic_or_duplicated(): void
    {
        $client = Client::factory()->create();
        $owner = User::factory()->create(['role' => 'User', 'client_id' => $client->id]);
        $user = User::factory()->create(['role' => 'User']);
        $this->actingAs($user)->patchJson('/api/users/'.$user->id, ['client_id' => $client->id])->assertForbidden();
        $mechanic = User::factory()->create(['role' => 'Mechanic']);
        $this->actingAs($mechanic)->patchJson('/api/users/'.$user->id, ['client_id' => $client->id])->assertForbidden();
        $admin = User::factory()->create(['role' => 'Admin']);
        $this->actingAs($admin)->patchJson('/api/users/'.$user->id, ['client_id' => $client->id])->assertUnprocessable();
        $this->patchJson('/api/users/'.$mechanic->id, ['client_id' => $client->id])->assertUnprocessable();
        $this->assertDatabaseHas('users', ['id' => $owner->id, 'client_id' => $client->id]);
        $this->assertDatabaseHas('users', ['id' => $user->id, 'client_id' => null]);
    }

    public function test_plate_search_ignores_case_spaces_and_hyphens(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'Mechanic']));
        $client = Client::factory()->create();
        $car = Vehicle::factory()->create(['plate' => 'AB-1234', 'client_id' => $client->id]);
        $order = OrderFactory::new()->create(['plate' => 'AB-1234', 'vehicle_id' => $car->id, 'client_id' => $client->id]);
        foreach (['ab1234', 'AB 1234', 'ab-1234'] as $term) {
            $q = '?q='.urlencode($term);
            $this->getJson('/api/vehicles'.$q)->assertJsonPath('data.0.id', $car->id);
            $this->getJson('/api/clients'.$q)->assertJsonPath('data.0.id', $client->id);
            $this->getJson('/api/orders'.$q.'&paginated=1')->assertJsonPath('data.0.id', $order->id);
            $this->getJson('/api/search'.$q)->assertJsonPath('vehicles.0.id', $car->id)->assertJsonPath('orders.0.id', $order->id);
        }
    }

    public function test_name_suggestions_are_bounded_and_staff_only(): void
    {
        $order = OrderFactory::new()->create();
        $order->parts()->create(['name' => 'Oil filter', 'part_number' => 'PRIVATE', 'purchase_price' => 3, 'customer_price' => 5]);
        $this->actingAs(User::factory()->create(['role' => 'Mechanic']))
            ->getJson('/api/item-suggestions?q=oil&kind=parts')->assertExactJson(['Oil filter']);
        $this->getJson('/api/item-suggestions?q=o&kind=parts')->assertUnprocessable();
        $this->actingAs(User::factory()->create(['role' => 'User']))
            ->getJson('/api/item-suggestions?q=oil&kind=parts')->assertForbidden();
    }

    public function test_cyrillic_client_search_is_case_insensitive(): void
    {
        $client = Client::factory()->create(['name' => 'Александр Константинов']);
        $this->actingAs(User::factory()->create(['role' => 'Admin']));
        foreach (['Александр', 'АЛЕКСАНДР', 'александр'] as $term) {
            $this->getJson('/api/clients?q='.urlencode($term))->assertJsonPath('data.0.id', $client->id);
        }
    }
}
