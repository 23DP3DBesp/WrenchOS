<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use App\Models\Vehicle;
use Database\Factories\OrderFactory;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class OrderDetailsTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role' => 'Mechanic']));
    }

    public function test_details_keep_intake_customer_when_vehicle_has_a_new_owner(): void
    {
        $original = Client::factory()->create(['phone' => '+37120000001']);
        $newOwner = Client::factory()->create();
        $car = Vehicle::factory()->create(['client_id' => $newOwner->id]);
        $order = OrderFactory::new()->create(['vehicle_id' => $car->id, 'client_id' => $original->id, 'customer' => 'Intake customer']);

        $this->getJson("/api/orders/{$order->id}")->assertOk()
            ->assertJsonPath('customer', 'Intake customer')
            ->assertJsonPath('client.id', $original->id)
            ->assertJsonPath('client.phone', '+37120000001')
            ->assertJsonPath('vehicle.id', $car->id);
    }

    public function test_manual_order_details_do_not_require_linked_records(): void
    {
        $order = OrderFactory::new()->create();

        $this->getJson("/api/orders/{$order->id}")->assertOk()
            ->assertJsonPath('car', 'Mercedes-Benz E280')
            ->assertJsonPath('vehicle', null)->assertJsonPath('client', null);
    }

    public function test_missing_order_returns_404_for_read_and_status_change(): void
    {
        $this->getJson('/api/orders/99999')->assertNotFound();
        $this->patchJson('/api/orders/99999/status', ['status' => 'Ready'])->assertNotFound();
    }

    public function test_status_update_does_not_overwrite_order_details_and_records_actual_completion(): void
    {
        $this->travelTo('2026-09-25 14:20:00');
        $order = OrderFactory::new()->create(['price' => 125, 'description' => 'Original work']);

        $this->patchJson("/api/orders/{$order->id}/status", ['status' => 'Completed', 'price' => 0, 'description' => 'Overwrite', 'completed_at' => '2030-01-01'])
            ->assertOk()->assertJsonPath('status', 'Completed')->assertJsonPath('completed_at', '2026-09-25T14:20:00.000000Z');

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'Completed', 'price' => 125, 'description' => 'Original work', 'completed_at' => '2026-09-25 14:20:00']);
    }

    public function test_invalid_status_is_rejected_without_changing_order(): void
    {
        $order = OrderFactory::new()->create();

        $this->patchJson("/api/orders/{$order->id}/status", ['status' => 'Overdue'])
            ->assertUnprocessable()->assertJsonValidationErrors(['status' => 'The selected status is invalid.']);

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'Waiting', 'completed_at' => null]);
    }

    public function test_status_is_required(): void
    {
        $order = OrderFactory::new()->create();

        $this->patchJson("/api/orders/{$order->id}/status", [])
            ->assertUnprocessable()->assertJsonValidationErrors(['status' => 'The status field is required.']);
    }

    public function test_repeating_completed_status_preserves_actual_timestamp(): void
    {
        $order = OrderFactory::new()->create(['status' => 'Completed', 'completed_at' => '2026-09-24 10:00:00']);

        $this->patchJson("/api/orders/{$order->id}/status", ['status' => 'Completed'])->assertOk()
            ->assertJsonPath('completed_at', '2026-09-24T10:00:00.000000Z');

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'completed_at' => '2026-09-24 10:00:00']);
    }

    public function test_reopening_completed_order_removes_current_completion_date(): void
    {
        $order = OrderFactory::new()->create(['status' => 'Completed', 'completed_at' => '2026-09-24 10:00:00']);

        $this->patchJson("/api/orders/{$order->id}/status", ['status' => 'In Progress'])->assertOk()->assertJsonPath('completed_at', null);

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'In Progress', 'completed_at' => null]);
    }

    public function test_customer_request_is_saved_separately_from_work_description(): void
    {
        $response = $this->postJson('/api/orders', ['car' => 'BMW', 'plate' => 'QA-1', 'customer' => 'Test', 'price' => 0, 'description' => 'Inspect brakes', 'customer_request' => 'Noise when braking']);
        $response->assertCreated()->assertJsonPath('customer_request', 'Noise when braking')->assertJsonPath('description', 'Inspect brakes');
        $this->assertDatabaseHas('orders', ['id' => $response->json('id'), 'customer_request' => 'Noise when braking', 'description' => 'Inspect brakes']);
    }

    public function test_customer_request_length_is_validated(): void
    {
        $order = OrderFactory::new()->create();
        $this->putJson("/api/orders/{$order->id}", ['car' => $order->car, 'plate' => $order->plate, 'customer' => $order->customer, 'price' => 10, 'status' => 'Waiting', 'customer_request' => str_repeat('x', 2001)])
            ->assertUnprocessable()->assertJsonValidationErrors('customer_request');
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'customer_request' => null]);
    }
}
