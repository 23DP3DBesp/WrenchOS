<?php

namespace Tests\Feature;

use App\Models\OrderLabour;
use App\Models\OrderPart;
use App\Models\User;
use App\Models\Vehicle;
use Database\Factories\OrderFactory;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class VehicleHistoryTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role' => 'Admin']));
    }

    public function test_completion_records_actual_time_and_ignores_submitted_timestamp(): void
    {
        $this->travelTo('2026-09-25 14:20:00');
        $car = Vehicle::factory()->create();
        $order = OrderFactory::new()->create(['vehicle_id' => $car->id]);

        $response = $this->putJson("/api/orders/{$order->id}", ['status' => 'Completed', 'price' => 120, 'completed_at' => '2030-01-01']);

        $response->assertOk()->assertJsonPath('completed_at', '2026-09-25T14:20:00.000000Z');
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'completed_at' => '2026-09-25 14:20:00']);
    }

    public function test_editing_completed_order_preserves_completion_time(): void
    {
        $car = Vehicle::factory()->create();
        $order = OrderFactory::new()->create(['vehicle_id' => $car->id, 'status' => 'Completed', 'completed_at' => '2026-09-24 10:00:00']);

        $response = $this->putJson("/api/orders/{$order->id}", ['status' => 'Completed', 'price' => 130]);

        $response->assertOk()->assertJsonPath('completed_at', '2026-09-24T10:00:00.000000Z');
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'price' => 130, 'completed_at' => '2026-09-24 10:00:00']);
    }

    public function test_reopening_order_clears_completion_and_removes_it_from_history(): void
    {
        $car = Vehicle::factory()->create();
        $order = OrderFactory::new()->create(['vehicle_id' => $car->id, 'status' => 'Completed', 'completed_at' => '2026-09-24 10:00:00']);

        $response = $this->putJson("/api/orders/{$order->id}", ['status' => 'In Progress', 'price' => 130]);

        $response->assertOk()->assertJsonPath('completed_at', null);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'In Progress', 'completed_at' => null]);
        $this->getJson("/api/vehicles/{$car->id}/history")->assertOk()->assertJsonPath('total', 0);
    }

    public function test_history_includes_only_completed_orders_for_this_car_newest_first(): void
    {
        $car = Vehicle::factory()->create();
        $older = OrderFactory::new()->create(['vehicle_id' => $car->id, 'status' => 'Completed', 'completed_at' => '2026-09-20 10:00:00']);
        $newer = OrderFactory::new()->create(['vehicle_id' => $car->id, 'status' => 'Completed', 'completed_at' => '2026-09-25 10:00:00']);
        $unknown = OrderFactory::new()->create(['vehicle_id' => $car->id, 'status' => 'Completed']);
        OrderPart::factory()->create(['order_id' => $unknown->id, 'warranty_days' => 365]);
        OrderFactory::new()->create(['vehicle_id' => $car->id, 'status' => 'Ready']);
        OrderFactory::new()->create(['vehicle_id' => $car->id, 'status' => 'Cancelled']);
        OrderFactory::new()->create(['vehicle_id' => Vehicle::factory()->create()->id, 'status' => 'Completed']);

        $response = $this->getJson("/api/vehicles/{$car->id}/history");

        $response->assertOk()->assertJsonPath('total', 3)->assertJsonPath('data.0.id', $newer->id)
            ->assertJsonPath('data.1.id', $older->id)->assertJsonPath('data.2.id', $unknown->id)->assertJsonPath('data.2.completed_at', null);
    }

    public function test_legacy_completed_order_does_not_gain_invented_timestamp_when_edited(): void
    {
        $car = Vehicle::factory()->create();
        $order = OrderFactory::new()->create(['vehicle_id' => $car->id, 'status' => 'Completed']);

        $this->putJson("/api/orders/{$order->id}", ['status' => 'Completed', 'price' => 30])->assertOk()->assertJsonPath('completed_at', null);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'completed_at' => null]);
    }

    public function test_history_is_paginated(): void
    {
        $car = Vehicle::factory()->create();
        OrderFactory::new()->count(11)->create(['vehicle_id' => $car->id, 'status' => 'Completed']);

        $this->getJson("/api/vehicles/{$car->id}/history?page=2")->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('total', 11);
    }

    public function test_service_plan_is_saved_per_vehicle_and_returned_in_vehicle_card(): void
    {
        $car = Vehicle::factory()->create(['mileage' => 120000]);

        $this->putJson("/api/vehicles/{$car->id}/service-plan", [
            'deferred_recommendation' => 'Replace rear brake pads',
            'next_service_date' => '2026-11-14',
            'next_service_mileage' => 125000,
            'next_service_note' => 'Check front suspension noise',
        ])->assertOk()->assertJsonPath('vehicle_id', $car->id);

        $this->getJson("/api/vehicles/{$car->id}")
            ->assertOk()
            ->assertJsonPath('service_plan.deferred_recommendation', 'Replace rear brake pads')
            ->assertJsonPath('service_plan.next_service_date', '2026-11-14T00:00:00.000000Z')
            ->assertJsonPath('service_plan.next_service_mileage', 125000)
            ->assertJsonPath('next_service_overdue', false);
    }

    public function test_vehicle_history_includes_completed_work_parts_mileage_and_warranty_expiry(): void
    {
        $this->travelTo('2026-10-14 10:00:00');
        $car = Vehicle::factory()->create();
        $order = OrderFactory::new()->create([
            'vehicle_id' => $car->id,
            'mileage' => 119500,
            'status' => 'Completed',
            'completed_at' => '2026-10-10 10:00:00',
        ]);
        OrderPart::factory()->create(['order_id' => $order->id, 'warranty_days' => 365]);
        OrderLabour::factory()->create(['order_id' => $order->id, 'warranty_days' => 90]);

        $this->getJson("/api/vehicles/{$car->id}/history")
            ->assertOk()
            ->assertJsonPath('data.0.mileage', 119500)
            ->assertJsonPath('data.0.parts.0.warranty_expires_at', '2027-10-10')
            ->assertJsonPath('data.0.labours.0.warranty_expires_at', '2027-01-08')
            ->assertJsonMissingPath('data.0.parts.0.purchase_price')
            ->assertJsonMissingPath('data.0.parts.0.margin');
        $this->getJson("/api/vehicles/{$car->id}/history")
            ->assertJsonPath('data.1.parts.0.warranty_expires_at', null);
    }
}
