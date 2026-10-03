<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use App\Models\Vehicle;
use Database\Factories\OrderFactory;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class VehicleApiTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role' => 'Mechanic']));
    }

    public function test_creates_vehicle_and_links_existing_owner(): void
    {
        $client = Client::factory()->create();
        $payload = ['make' => 'Mercedes-Benz', 'model' => 'E280', 'year' => 2006, 'plate' => ' ab-1234 ', 'vin' => ' wdb21112345678901 ', 'mileage' => 284120, 'fuel' => 'Diesel', 'client_id' => $client->id, 'id' => 99999, 'status' => 'Ready'];

        $response = $this->postJson('/api/vehicles', $payload);

        $response->assertCreated()->assertJsonPath('client.id', $client->id)->assertJsonPath('plate', 'AB-1234')->assertJsonPath('vin', 'WDB21112345678901')->assertJsonPath('mileage', 284120)->assertJsonMissingPath('status');
        $this->assertDatabaseHas('vehicles', ['make' => 'Mercedes-Benz', 'model' => 'E280', 'client_id' => $client->id, 'vin' => 'WDB21112345678901', 'year' => 2006, 'fuel' => 'Diesel']);
        $this->assertDatabaseMissing('vehicles', ['id' => 99999]);
        $this->assertDatabaseCount('clients', 1);
    }

    public function test_creates_vehicle_with_only_make_and_model(): void
    {
        $response = $this->postJson('/api/vehicles', ['make' => '  BMW  ', 'model' => '530d']);

        $response->assertCreated()->assertJsonPath('make', 'BMW')->assertJsonPath('client', null)->assertJsonPath('mileage', null)->assertJsonPath('vin', null);
        $this->assertDatabaseHas('vehicles', ['make' => 'BMW', 'model' => '530d', 'client_id' => null, 'year' => null, 'plate' => null, 'vin' => null, 'mileage' => null, 'fuel' => null]);
    }

    public function test_returns_paginated_vehicles_in_stable_order_with_owners(): void
    {
        $client = Client::factory()->create();
        Vehicle::factory()->for($client)->count(21)->sequence(fn ($sequence) => ['model' => sprintf('Car %02d', $sequence->index)])->create();

        $response = $this->getJson('/api/vehicles?page=2');

        $response->assertOk()->assertJsonPath('total', 21)->assertJsonCount(1, 'data')->assertJsonPath('data.0.model', 'Car 20')->assertJsonPath('data.0.client.id', $client->id);
    }

    #[TestWith(['mercedes'])]
    #[TestWith(['e280'])]
    #[TestWith(['ab-1234'])]
    #[TestWith(['wdb211'])]
    public function test_searches_by_make_model_plate_and_vin(string $query): void
    {
        $car = Vehicle::factory()->create(['plate' => 'AB-1234', 'vin' => 'WDB21112345678901']);
        Vehicle::factory()->create(['make' => 'Audi', 'model' => 'A6', 'plate' => 'CD-9876', 'vin' => 'WAU12345678901234']);

        $response = $this->getJson('/api/vehicles?'.http_build_query(['q' => $query]));

        $response->assertOk()->assertJsonPath('total', 1)->assertJsonPath('data.0.id', $car->id);
    }

    #[TestWith(['%'])]
    #[TestWith(['_'])]
    #[TestWith(["' OR 1=1 --"])]
    public function test_search_treats_wildcards_and_sql_as_literal_text(string $query): void
    {
        $car = Vehicle::factory()->create(['model' => 'Special '.$query]);
        Vehicle::factory()->create();

        $response = $this->getJson('/api/vehicles?'.http_build_query(['q' => $query]));

        $response->assertOk()->assertJsonPath('total', 1)->assertJsonPath('data.0.id', $car->id);
    }

    public function test_owner_filter_applies_to_every_search_field(): void
    {
        $owner = Client::factory()->create();
        $car = Vehicle::factory()->for($owner)->create(['plate' => 'AB-1234']);
        Vehicle::factory()->for(Client::factory())->create(['plate' => 'AB-1234']);
        Vehicle::factory()->for($owner)->create(['plate' => 'CD-5678']);

        $response = $this->getJson('/api/vehicles?'.http_build_query(['client_id' => $owner->id, 'q' => 'AB-1234']));

        $response->assertOk()->assertJsonPath('total', 1)->assertJsonPath('data.0.id', $car->id);
    }

    public function test_shows_vehicle_with_owner_contact_details(): void
    {
        $owner = Client::factory()->create(['phone' => '+371 21234567']);
        $car = Vehicle::factory()->for($owner)->create();

        $response = $this->getJson("/api/vehicles/{$car->id}");

        $response->assertOk()->assertJsonPath('id', $car->id)->assertJsonPath('client.phone', '+371 21234567');
    }

    public function test_updates_vehicle_and_reassigns_owner_without_changing_clients(): void
    {
        $oldOwner = Client::factory()->create();
        $newOwner = Client::factory()->create();
        $car = Vehicle::factory()->for($oldOwner)->create(['vin' => 'WDB21112345678901']);

        $response = $this->putJson("/api/vehicles/{$car->id}", ['make' => 'Mercedes-Benz', 'model' => 'E280 CDI', 'vin' => 'wdb21112345678901', 'mileage' => 300000, 'client_id' => $newOwner->id]);

        $response->assertOk()->assertJsonPath('client.id', $newOwner->id)->assertJsonPath('model', 'E280 CDI');
        $this->assertDatabaseHas('vehicles', ['id' => $car->id, 'client_id' => $newOwner->id, 'mileage' => 300000]);
        $this->assertModelExists($oldOwner);
        $this->assertModelExists($newOwner);
    }

    public function test_clears_optional_fields_and_unlinks_owner(): void
    {
        $car = Vehicle::factory()->for(Client::factory())->create();

        $response = $this->putJson("/api/vehicles/{$car->id}", ['make' => 'BMW', 'model' => '530d', 'year' => '', 'vin' => '', 'plate' => '', 'mileage' => null, 'fuel' => null, 'client_id' => null]);

        $response->assertOk()->assertJsonPath('client', null)->assertJsonPath('vin', null);
        $this->assertDatabaseHas('vehicles', ['id' => $car->id, 'client_id' => null, 'year' => null, 'vin' => null, 'plate' => null, 'mileage' => null, 'fuel' => null]);
    }

    public function test_rejects_duplicate_vin_case_insensitively_without_creating_record(): void
    {
        Vehicle::factory()->create(['vin' => 'WDB21112345678901']);

        $response = $this->postJson('/api/vehicles', ['make' => 'Mercedes-Benz', 'model' => 'E280', 'vin' => ' wdb21112345678901 ']);

        $response->assertUnprocessable()->assertJsonValidationErrors(['vin' => 'The vin has already been taken.']);
        $this->assertDatabaseCount('vehicles', 1);
    }

    public function test_rejects_duplicate_vin_update_and_preserves_vehicle(): void
    {
        Vehicle::factory()->create(['vin' => 'WDB21112345678901']);
        $car = Vehicle::factory()->create(['vin' => 'WAU12345678901234']);

        $response = $this->putJson("/api/vehicles/{$car->id}", ['make' => 'Changed', 'model' => 'Changed', 'vin' => 'WDB21112345678901']);

        $response->assertUnprocessable()->assertJsonValidationErrors(['vin']);
        $this->assertDatabaseHas('vehicles', ['id' => $car->id, 'make' => $car->make, 'vin' => 'WAU12345678901234']);
    }

    public function test_allows_multiple_vehicles_without_vin_and_zero_mileage(): void
    {
        Vehicle::factory()->create(['vin' => null]);

        $response = $this->postJson('/api/vehicles', ['make' => 'BMW', 'model' => '530d', 'mileage' => 0]);

        $response->assertCreated()->assertJsonPath('mileage', 0);
        $this->assertDatabaseHas('vehicles', ['model' => '530d', 'vin' => null, 'mileage' => 0]);
    }

    public function test_requires_make_and_model(): void
    {
        $response = $this->postJson('/api/vehicles', []);

        $response->assertUnprocessable()->assertJsonValidationErrors(['make' => 'The make field is required.', 'model' => 'The model field is required.']);
        $this->assertDatabaseCount('vehicles', 0);
    }

    #[TestWith(['year', 1800, 'The year field must be between 1886 and 2027.'])]
    #[TestWith(['year', 2028, 'The year field must be between 1886 and 2027.'])]
    #[TestWith(['year', 2006.5, 'The year field must be an integer.'])]
    #[TestWith(['mileage', -1, 'The mileage field must be between 0 and 9999999.'])]
    #[TestWith(['mileage', 10000000, 'The mileage field must be between 0 and 9999999.'])]
    #[TestWith(['mileage', 12.5, 'The mileage field must be an integer.'])]
    #[TestWith(['client_id', 999999, 'The selected client id is invalid.'])]
    #[TestWith(['client_id', 'bad', 'The client id field must be an integer.'])]
    #[TestWith(['vin', 'BAD VIN!', 'The vin field format is invalid.'])]
    #[TestWith(['make', [], 'The make field is required.'])]
    #[TestWith(['model', 123, 'The model field must be a string.'])]
    #[TestWith(['fuel', 123, 'The fuel field must be a string.'])]
    #[TestWith(['plate', 123, 'The plate field must be a string.'])]
    public function test_returns_422_for_invalid_vehicle_data(string $field, mixed $value, string $message): void
    {
        $this->travelTo('2026-09-25');

        $response = $this->postJson('/api/vehicles', ['make' => 'BMW', 'model' => '530d', $field => $value]);

        $response->assertUnprocessable()->assertJsonValidationErrors([$field => $message]);
        $this->assertDatabaseCount('vehicles', 0);
    }

    #[TestWith(['make', 100])]
    #[TestWith(['model', 100])]
    #[TestWith(['plate', 32])]
    #[TestWith(['vin', 32])]
    #[TestWith(['fuel', 40])]
    public function test_returns_422_for_overlong_fields(string $field, int $limit): void
    {
        $response = $this->postJson('/api/vehicles', ['make' => 'BMW', 'model' => '530d', $field => str_repeat('A', $limit + 1)]);

        $response->assertUnprocessable()->assertJsonValidationErrors([$field => "The {$field} field must not be greater than {$limit} characters."]);
        $this->assertDatabaseCount('vehicles', 0);
    }

    public function test_deletes_only_target_vehicle_and_keeps_owner_and_legacy_orders(): void
    {
        $owner = Client::factory()->create();
        $car = Vehicle::factory()->for($owner)->create();
        $other = Vehicle::factory()->for($owner)->create();
        $order = OrderFactory::new()->create(['plate' => $car->plate]);

        $response = $this->deleteJson("/api/vehicles/{$car->id}");

        $response->assertNoContent();
        $this->assertModelMissing($car);
        $this->assertModelExists($other);
        $this->assertModelExists($owner);
        $this->assertModelExists($order);
    }

    public function test_returns_409_when_deleting_client_with_vehicles(): void
    {
        $client = Client::factory()->create();
        $car = Vehicle::factory()->for($client)->create();

        $response = $this->deleteJson("/api/clients/{$client->id}");

        $response->assertConflict()->assertJsonPath('message', 'This client has vehicles. Reassign or unlink them before deleting the client.');
        $this->assertModelExists($client);
        $this->assertModelExists($car);
    }

    public function test_client_search_matches_linked_plate_and_counts_vehicles_without_duplicates(): void
    {
        $client = Client::factory()->create();
        Vehicle::factory()->for($client)->count(2)->create(['plate' => 'AB-1234']);
        Vehicle::factory()->for(Client::factory())->create(['plate' => 'CD-5678']);

        $response = $this->getJson('/api/clients?q=ab-1234');

        $response->assertOk()->assertJsonPath('total', 1)->assertJsonPath('data.0.id', $client->id)->assertJsonPath('data.0.vehicles_count', 2);
    }

    #[TestWith(['GET'])]
    #[TestWith(['PUT'])]
    #[TestWith(['DELETE'])]
    public function test_returns_404_for_missing_vehicle(string $method): void
    {
        $this->json($method, '/api/vehicles/999999')->assertNotFound();
    }

    #[TestWith(['page', -1])]
    #[TestWith(['q', ['invalid']])]
    #[TestWith(['client_id', 999999])]
    public function test_returns_422_for_invalid_search_parameters(string $field, mixed $value): void
    {
        $this->getJson('/api/vehicles?'.http_build_query([$field => $value]))->assertUnprocessable()->assertJsonValidationErrors([$field]);
    }

    public function test_returns_empty_list_when_nothing_matches(): void
    {
        Vehicle::factory()->create();

        $this->getJson('/api/vehicles?q=no-such-vehicle')->assertOk()->assertJsonPath('total', 0)->assertJsonCount(0, 'data');
    }
}
