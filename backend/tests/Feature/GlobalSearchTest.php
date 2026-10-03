<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use App\Models\Vehicle;
use Database\Factories\OrderFactory;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class GlobalSearchTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role' => 'Mechanic']));
    }

    public function test_plate_search_returns_all_three_groups(): void
    {
        $client = Client::factory()->create();
        $vehicle = Vehicle::factory()->for($client)->create(['plate' => 'AB-1234']);
        $order = OrderFactory::new()->create(['vehicle_id' => $vehicle->id, 'client_id' => $client->id, 'plate' => 'AB-1234']);
        Vehicle::factory()->create(['plate' => 'XX-9999']);

        $response = $this->getJson('/api/search?q=ab-1234');

        $response->assertOk()->assertJsonCount(1, 'vehicles')->assertJsonCount(1, 'clients')->assertJsonCount(1, 'orders')
            ->assertJsonPath('vehicles.0.id', $vehicle->id)->assertJsonPath('clients.0.id', $client->id)->assertJsonPath('orders.0.id', $order->id)
            ->assertJsonMissingPath('orders.0.price')->assertJsonMissingPath('orders.0.description')->assertJsonMissingPath('orders.0.vehicle');
    }

    #[TestWith(['Mercedes E280'])]
    #[TestWith(['wdb211'])]
    public function test_searches_vehicle_fields_and_linked_orders(string $term): void
    {
        $vehicle = Vehicle::factory()->create(['vin' => 'WDB21112345678901']);
        $order = OrderFactory::new()->create(['vehicle_id' => $vehicle->id, 'car' => 'Old label']);

        $response = $this->getJson('/api/search?'.http_build_query(['q' => $term]));

        $response->assertOk()->assertJsonPath('vehicles.0.id', $vehicle->id)->assertJsonPath('orders.0.id', $order->id)->assertJsonCount(0, 'clients');
    }

    #[TestWith(['denis bespalov'])]
    #[TestWith(['21234567'])]
    #[TestWith(['DENIS@EXAMPLE.TEST'])]
    public function test_searches_client_contacts_and_historical_owner_orders(string $term): void
    {
        $client = Client::factory()->create(['name' => 'Denis Bespalov', 'phone' => '+371 21234567', 'email' => 'denis@example.test']);
        $vehicle = Vehicle::factory()->for(Client::factory())->create();
        $order = OrderFactory::new()->create(['vehicle_id' => $vehicle->id, 'client_id' => $client->id, 'customer' => 'Original name']);

        $response = $this->getJson('/api/search?'.http_build_query(['q' => $term]));

        $response->assertOk()->assertJsonPath('clients.0.id', $client->id)->assertJsonPath('orders.0.id', $order->id);
    }

    #[TestWith(['#42'])]
    #[TestWith(['42'])]
    public function test_searches_exact_order_number(string $term): void
    {
        OrderFactory::new()->create(['id' => 42, 'car' => 'Car', 'plate' => 'AA', 'customer' => 'Client']);
        OrderFactory::new()->create(['id' => 142, 'car' => 'Car', 'plate' => 'BB', 'customer' => 'Client']);

        $response = $this->getJson('/api/search?'.http_build_query(['q' => $term]));

        $response->assertOk()->assertJsonCount(1, 'orders')->assertJsonPath('orders.0.id', 42);
    }

    public function test_keeps_legacy_order_searchable_by_snapshot(): void
    {
        $order = OrderFactory::new()->create(['car' => 'Unique legacy car', 'plate' => 'OLD-123', 'customer' => 'Previous owner']);

        $response = $this->getJson('/api/search?q=previous%20owner');

        $response->assertOk()->assertJsonPath('orders.0.id', $order->id)->assertJsonCount(0, 'vehicles')->assertJsonCount(0, 'clients');
    }

    #[TestWith(['%'])]
    #[TestWith(['_'])]
    #[TestWith(['!'])]
    #[TestWith(["' OR 1=1 --"])]
    public function test_special_characters_are_literal_and_do_not_return_unrelated_records(string $term): void
    {
        $client = Client::factory()->create(['name' => 'Special '.$term]);
        $vehicle = Vehicle::factory()->create(['model' => 'Special '.$term]);
        $order = OrderFactory::new()->create(['car' => 'Special '.$term]);
        Client::factory()->create(['name' => 'Other', 'email' => null, 'phone' => null]);
        Vehicle::factory()->create(['model' => 'Other']);
        OrderFactory::new()->create(['car' => 'Other']);

        $response = $this->getJson('/api/search?'.http_build_query(['q' => $term]));

        $response->assertOk()->assertJsonCount(1, 'clients')->assertJsonCount(1, 'vehicles')->assertJsonCount(1, 'orders')
            ->assertJsonPath('clients.0.id', $client->id)->assertJsonPath('vehicles.0.id', $vehicle->id)->assertJsonPath('orders.0.id', $order->id);
    }

    public function test_caps_each_group_at_five_with_a_more_indicator(): void
    {
        Client::factory()->count(6)->create(['name' => 'Match']);
        Vehicle::factory()->count(6)->create(['model' => 'Match']);
        OrderFactory::new()->count(6)->create(['car' => 'Match']);

        $response = $this->getJson('/api/search?q=match');

        $response->assertOk()->assertJsonCount(5, 'clients')->assertJsonCount(5, 'vehicles')->assertJsonCount(5, 'orders')
            ->assertJsonPath('has_more', ['vehicles' => true, 'clients' => true, 'orders' => true]);
    }

    public function test_linked_vehicles_do_not_duplicate_client_search_results(): void
    {
        $client = Client::factory()->create();
        Vehicle::factory()->for($client)->count(2)->create(['plate' => 'AB-1234']);

        $response = $this->getJson('/api/search?q=AB-1234');

        $response->assertOk()->assertJsonCount(1, 'clients')->assertJsonPath('has_more.clients', false);
    }

    #[TestWith([''])]
    #[TestWith(['   '])]
    #[TestWith(['no-such-match'])]
    public function test_blank_or_unmatched_query_returns_empty_groups(string $term): void
    {
        Client::factory()->create(['name' => 'Denis', 'phone' => null, 'email' => null]);
        Vehicle::factory()->create();
        OrderFactory::new()->create();

        $response = $this->getJson('/api/search?'.http_build_query(['q' => $term]));

        $response->assertOk()->assertExactJson(['vehicles' => [], 'clients' => [], 'orders' => [], 'has_more' => ['vehicles' => false, 'clients' => false, 'orders' => false]]);
    }

    public function test_returns_422_for_overlong_query(): void
    {
        $this->getJson('/api/search?'.http_build_query(['q' => str_repeat('a', 256)]))->assertUnprocessable()
            ->assertJsonValidationErrors(['q' => 'The q field must not be greater than 255 characters.']);
    }

    public function test_returns_422_for_array_query(): void
    {
        $this->getJson('/api/search?q[]=a')->assertUnprocessable()->assertJsonValidationErrors(['q' => 'The q field must be a string.']);
    }
}
