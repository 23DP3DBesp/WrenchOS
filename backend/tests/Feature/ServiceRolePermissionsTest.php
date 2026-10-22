<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\OrderPart;
use App\Models\User;
use App\Models\Vehicle;
use Database\Factories\OrderFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceRolePermissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_mechanics_can_read_clients_but_only_service_admins_can_manage_client_records(): void
    {
        $mechanic = User::factory()->create(['role' => 'Mechanic']);
        $client = Client::factory()->create();

        $this->actingAs($mechanic)->getJson('/api/clients')->assertOk();
        $this->postJson('/api/clients', ['name' => 'New client'])->assertForbidden();
        $this->putJson('/api/clients/'.$client->id, ['name' => 'Changed client'])->assertForbidden();
        $this->deleteJson('/api/clients/'.$client->id)->assertForbidden();
        $this->assertDatabaseHas('clients', ['id' => $client->id, 'name' => $client->name]);

        $admin = User::factory()->create(['role' => 'Admin']);
        $this->actingAs($admin)->postJson('/api/clients', ['name' => 'New client'])
            ->assertCreated()->assertJsonPath('name', 'New client');
    }

    public function test_mechanics_can_advance_work_but_cannot_edit_order_financials_or_cancel_orders(): void
    {
        $mechanic = User::factory()->create(['role' => 'Mechanic']);
        $order = OrderFactory::new()->create(['status' => 'Waiting']);

        $this->actingAs($mechanic)->patchJson('/api/orders/'.$order->id.'/status', ['status' => 'In Progress'])
            ->assertOk()->assertJsonPath('status', 'In Progress');
        $this->patchJson('/api/orders/'.$order->id.'/status', ['status' => 'Cancelled'])->assertForbidden();
        $this->putJson('/api/orders/'.$order->id, [
            'car' => $order->car,
            'plate' => $order->plate,
            'customer' => $order->customer,
            'status' => 'Completed',
            'price' => 1,
        ])->assertForbidden();
        $this->deleteJson('/api/orders/'.$order->id)->assertForbidden();
        $this->postJson('/api/orders/'.$order->id.'/automatic-pricing')->assertForbidden();
        $this->postJson('/api/orders/'.$order->id.'/parts', ['name' => 'Oil filter', 'purchase_price' => 10, 'customer_price' => 20])->assertForbidden();
        $this->postJson('/api/orders/'.$order->id.'/labours', ['name' => 'Inspection', 'customer_price' => 20])->assertForbidden();
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'In Progress', 'price' => '241.50']);
    }

    public function test_mechanics_can_read_work_items_without_purchase_cost_or_margin(): void
    {
        $mechanic = User::factory()->create(['role' => 'Mechanic']);
        $part = OrderPart::factory()->create(['purchase_price' => '10.00', 'customer_price' => '15.00']);

        $this->actingAs($mechanic)->getJson('/api/orders/'.$part->order_id)
            ->assertOk()->assertJsonMissingPath('pricing.purchase')->assertJsonMissingPath('pricing.parts_margin');
        $this->getJson('/api/orders/'.$part->order_id.'/parts')->assertOk()
            ->assertJsonMissingPath('0.purchase_price')->assertJsonMissingPath('0.margin')->assertJsonPath('0.customer_price', '15.00');
    }

    public function test_mechanics_cannot_transfer_a_vehicle_to_another_client(): void
    {
        $mechanic = User::factory()->create(['role' => 'Mechanic']);
        $firstClient = Client::factory()->create();
        $secondClient = Client::factory()->create();
        $vehicle = Vehicle::factory()->create(['client_id' => $firstClient->id]);

        $this->actingAs($mechanic)->putJson('/api/vehicles/'.$vehicle->id, [
            'make' => $vehicle->make,
            'model' => $vehicle->model,
            'year' => $vehicle->year,
            'plate' => $vehicle->plate,
            'vin' => $vehicle->vin,
            'mileage' => $vehicle->mileage,
            'fuel' => $vehicle->fuel,
            'client_id' => $secondClient->id,
        ])->assertForbidden();

        $this->assertDatabaseHas('vehicles', ['id' => $vehicle->id, 'client_id' => $firstClient->id]);
    }

    public function test_mechanics_cannot_reopen_completed_or_cancelled_orders(): void
    {
        $mechanic = User::factory()->create(['role' => 'Mechanic']);
        $completed = OrderFactory::new()->create(['status' => 'Completed']);
        $cancelled = OrderFactory::new()->create(['status' => 'Cancelled']);

        $this->actingAs($mechanic)->patchJson('/api/orders/'.$completed->id.'/status', ['status' => 'In Progress'])->assertForbidden();
        $this->patchJson('/api/orders/'.$cancelled->id.'/status', ['status' => 'In Progress'])->assertForbidden();

        $this->assertDatabaseHas('orders', ['id' => $completed->id, 'status' => 'Completed']);
        $this->assertDatabaseHas('orders', ['id' => $cancelled->id, 'status' => 'Cancelled']);
    }

    public function test_clients_cannot_use_service_management_routes(): void
    {
        $client = User::factory()->create(['role' => 'User']);

        $this->actingAs($client)->getJson('/api/clients')->assertForbidden();
        $this->getJson('/api/orders')->assertForbidden();
        $this->getJson('/api/admin/overview')->assertForbidden();
    }
}
