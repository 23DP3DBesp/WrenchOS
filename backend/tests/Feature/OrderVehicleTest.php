<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use App\Models\Vehicle;
use Database\Factories\OrderFactory;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class OrderVehicleTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role' => 'Admin']));
    }

    public function test_creates_order_from_vehicle_and_ignores_forged_snapshot_fields(): void
    {
        $client = Client::factory()->create(['name' => 'Original owner']);
        $car = Vehicle::factory()->for($client)->create(['plate' => 'AB-1234', 'mileage' => 100000]);

        $response = $this->postJson('/api/orders', ['vehicle_id' => $car->id, 'price' => 80, 'car' => 'Forged', 'customer' => 'Wrong owner', 'client_id' => 99999, 'status' => 'Completed']);

        $response->assertCreated()->assertJsonPath('car', 'Mercedes-Benz E280')->assertJsonPath('customer', 'Original owner')->assertJsonPath('mileage', 100000)->assertJsonPath('status', 'Waiting');
        $this->assertDatabaseHas('orders', ['vehicle_id' => $car->id, 'client_id' => $client->id, 'plate' => 'AB-1234', 'mileage' => 100000]);
    }

    public function test_linked_order_can_record_an_intake_mileage_without_changing_vehicle(): void
    {
        $car = Vehicle::factory()->create(['mileage' => 100000]);

        $response = $this->postJson('/api/orders', ['vehicle_id' => $car->id, 'price' => 0, 'mileage' => 100100]);

        $response->assertCreated()->assertJsonPath('mileage', 100100)->assertJsonPath('customer', '')->assertJsonPath('client_id', null);
        $this->assertDatabaseHas('orders', ['vehicle_id' => $car->id, 'mileage' => 100100]);
        $this->assertDatabaseHas('vehicles', ['id' => $car->id, 'mileage' => 100000]);
    }

    public function test_allows_registered_car_without_plate_or_owner(): void
    {
        $car = Vehicle::factory()->create(['plate' => null, 'client_id' => null]);

        $response = $this->postJson('/api/orders', ['vehicle_id' => $car->id, 'price' => 0]);

        $response->assertCreated()->assertJsonPath('plate', '')->assertJsonPath('customer', '');
        $this->assertDatabaseHas('orders', ['vehicle_id' => $car->id, 'plate' => '', 'customer' => '']);
    }

    #[TestWith([true])]
    #[TestWith([false])]
    public function test_editing_linked_order_preserves_snapshot_after_car_and_owner_change(bool $includeId): void
    {
        $oldOwner = Client::factory()->create();
        $car = Vehicle::factory()->for(Client::factory())->create(['model' => 'Renamed', 'plate' => 'NEW-1']);
        $order = OrderFactory::new()->create(['vehicle_id' => $car->id, 'client_id' => $oldOwner->id, 'car' => 'Original car', 'plate' => 'OLD-1', 'customer' => 'Original owner', 'mileage' => 200000]);
        $payload = ['status' => 'Completed', 'price' => 100, 'car' => 'Forged', 'customer' => 'Changed'];
        if ($includeId) {
            $payload['vehicle_id'] = $car->id;
        }

        $response = $this->putJson("/api/orders/{$order->id}", $payload);

        $response->assertOk()->assertJsonPath('car', 'Original car')->assertJsonPath('customer', 'Original owner')->assertJsonPath('status', 'Completed');
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'vehicle_id' => $car->id, 'client_id' => $oldOwner->id, 'plate' => 'OLD-1', 'mileage' => 200000]);
    }

    public function test_explicitly_links_legacy_order_to_vehicle(): void
    {
        $order = OrderFactory::new()->create();
        $car = Vehicle::factory()->for(Client::factory())->create();

        $response = $this->putJson("/api/orders/{$order->id}", ['vehicle_id' => $car->id, 'status' => 'In Progress', 'price' => 100]);

        $response->assertOk()->assertJsonPath('vehicle_id', $car->id);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'vehicle_id' => $car->id, 'client_id' => $car->client_id, 'plate' => $car->plate]);
    }

    public function test_explicit_unlink_requires_manual_details_and_clears_relationships(): void
    {
        $car = Vehicle::factory()->for(Client::factory())->create();
        $order = OrderFactory::new()->create(['vehicle_id' => $car->id, 'client_id' => $car->client_id]);

        $response = $this->putJson("/api/orders/{$order->id}", ['vehicle_id' => null, 'car' => 'Manual car', 'plate' => 'MAN-1', 'customer' => 'Manual owner', 'price' => 100, 'status' => 'Waiting']);

        $response->assertOk()->assertJsonPath('vehicle_id', null)->assertJsonPath('client_id', null);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'vehicle_id' => null, 'client_id' => null, 'car' => 'Manual car']);
    }

    public function test_does_not_match_legacy_order_to_vehicle_by_plate(): void
    {
        $car = Vehicle::factory()->create(['plate' => 'AB-1234']);
        OrderFactory::new()->create(['plate' => 'AB-1234']);

        $response = $this->getJson("/api/vehicles/{$car->id}/orders");

        $response->assertOk()->assertJsonPath('total', 0);
        $this->assertDatabaseHas('orders', ['plate' => 'AB-1234', 'vehicle_id' => null]);
    }

    public function test_vehicle_orders_are_paginated_and_exclude_other_vehicles(): void
    {
        $car = Vehicle::factory()->create();
        OrderFactory::new()->count(11)->create(['vehicle_id' => $car->id]);
        OrderFactory::new()->create(['vehicle_id' => Vehicle::factory()->create()->id]);

        $response = $this->getJson("/api/vehicles/{$car->id}/orders?page=2");

        $response->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('total', 11)->assertJsonPath('data.0.vehicle_id', $car->id);
    }

    public function test_returns_409_and_preserves_car_with_orders(): void
    {
        $car = Vehicle::factory()->create();
        $order = OrderFactory::new()->create(['vehicle_id' => $car->id]);

        $response = $this->deleteJson("/api/vehicles/{$car->id}");

        $response->assertConflict()->assertJsonPath('message', 'This car has orders or a customer note and cannot be deleted.');
        $this->assertModelExists($car);
        $this->assertModelExists($order);
    }

    public function test_returns_409_for_historical_owner_even_after_vehicle_transfer(): void
    {
        $client = Client::factory()->create();
        $car = Vehicle::factory()->for(Client::factory())->create();
        $order = OrderFactory::new()->create(['vehicle_id' => $car->id, 'client_id' => $client->id]);

        $response = $this->deleteJson("/api/clients/{$client->id}");

        $response->assertConflict()->assertJsonPath('message', 'This client has orders and cannot be deleted.');
        $this->assertModelExists($client);
        $this->assertModelExists($order);
    }

    #[TestWith(['vehicle_id', 99999])]
    #[TestWith(['vehicle_id', 'bad'])]
    #[TestWith(['mileage', -1])]
    #[TestWith(['mileage', 1.5])]
    #[TestWith(['mileage', 10000000])]
    public function test_returns_422_for_invalid_relation_or_mileage(string $field, mixed $value): void
    {
        $car = Vehicle::factory()->create();

        $response = $this->postJson('/api/orders', ['vehicle_id' => $car->id, 'price' => 0, $field => $value]);

        $response->assertUnprocessable()->assertJsonValidationErrors([$field]);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_returns_404_for_missing_vehicle_order_list(): void
    {
        $this->getJson('/api/vehicles/99999/orders')->assertNotFound();
    }
}
