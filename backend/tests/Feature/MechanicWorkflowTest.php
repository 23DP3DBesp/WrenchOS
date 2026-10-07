<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\LabourTemplate;
use App\Models\User;
use App\Models\Vehicle;
use Database\Factories\OrderFactory;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class MechanicWorkflowTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function staff(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'Mechanic']));
    }

    private function appointment(?int $vehicleId = null): array
    {
        return ['title' => 'Brake check', 'customer' => 'Booked customer', 'bay' => '1', 'starts_at' => '2026-10-07T09:00:00+03:00', 'ends_at' => '2026-10-07T10:00:00+03:00', 'status' => 'Scheduled', 'vehicle_id' => $vehicleId, 'notes' => 'Internal intake note'];
    }

    public function test_intake_creates_one_order_and_preserves_linked_details(): void
    {
        $this->staff();
        $client = Client::factory()->create();
        $vehicle = Vehicle::factory()->create(['client_id' => $client->id]);
        $booking = $this->postJson('/api/appointments', $this->appointment($vehicle->id))->assertCreated()->json();
        $first = $this->postJson('/api/appointments/'.$booking['id'].'/intake', ['version' => 1])->assertCreated()->assertJsonPath('vehicle_id', $vehicle->id)->assertJsonPath('client_id', $client->id)->assertJsonPath('customer_request', 'Brake check')->assertJsonPath('pricing_mode', 'automatic');
        $this->postJson('/api/appointments/'.$booking['id'].'/intake', ['version' => 1])->assertOk()->assertJsonPath('id', $first->json('id'));
        $this->assertDatabaseCount('orders', 1);
        $this->getJson('/api/appointments/'.$booking['id'])->assertJsonPath('status', 'Accepted')->assertJsonPath('order_id', $first->json('id'));
    }

    public function test_manual_intake_requires_vehicle_details_and_cancelled_booking_cannot_be_admitted(): void
    {
        $this->staff();
        $booking = $this->postJson('/api/appointments', $this->appointment())->assertCreated()->json();
        $this->postJson('/api/appointments/'.$booking['id'].'/intake', ['version' => 1])->assertUnprocessable();
        $this->assertDatabaseCount('orders', 0);
        $this->putJson('/api/appointments/'.$booking['id'], [...$this->appointment(), 'status' => 'Cancelled', 'version' => 1])->assertOk();
        $this->postJson('/api/appointments/'.$booking['id'].'/intake', ['version' => 2, 'car' => 'Golf', 'plate' => 'AB-12'])->assertConflict();
    }

    public function test_stale_booking_cannot_be_admitted(): void
    {
        $this->staff();
        $booking = $this->postJson('/api/appointments', $this->appointment())->assertCreated()->json();
        $this->putJson('/api/appointments/'.$booking['id'], [...$this->appointment(), 'title' => 'New request', 'version' => 1])->assertOk();
        $this->postJson('/api/appointments/'.$booking['id'].'/intake', ['version' => 1, 'car' => 'Golf', 'plate' => 'AB-12'])->assertConflict();
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_quick_order_retry_does_not_duplicate_the_order(): void
    {
        $this->staff();
        $data = ['request_id' => 'f9e25ff4-0b6e-4b72-8b7d-7c36d3a75f9e', 'car' => 'Golf', 'plate' => 'AB-12', 'customer' => 'Client'];
        $id = $this->postJson('/api/orders', $data)->assertCreated()->json('id');
        $this->postJson('/api/orders', $data)->assertOk()->assertJsonPath('id', $id)->assertJsonMissingPath('request_id');
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_paginated_active_search_does_not_load_the_archive(): void
    {
        $this->staff();
        OrderFactory::new()->count(23)->create(['status' => 'In Progress', 'plate' => 'AB-12']);
        OrderFactory::new()->create(['status' => 'Completed', 'plate' => 'AB-12']);
        $this->getJson('/api/orders?paginated=1&active=1&q=AB-12')->assertOk()->assertJsonPath('total', 23)->assertJsonCount(20, 'data');
        $this->getJson('/api/orders?paginated=1&active=1&q=AB-12&page=2')->assertJsonCount(3, 'data');
    }

    public function test_stale_status_change_does_not_overwrite_another_mechanic(): void
    {
        $this->staff();
        $order = OrderFactory::new()->create(['status' => 'In Progress']);
        $this->patchJson('/api/orders/'.$order->id.'/status', ['status' => 'Ready', 'expected_status' => 'Waiting'])->assertConflict();
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'In Progress']);
    }

    public function test_templates_are_readable_by_staff_but_only_admin_can_modify_them(): void
    {
        $this->staff();
        $this->getJson('/api/labour-templates')->assertOk();
        $this->postJson('/api/labour-templates', ['name' => 'Inspection', 'customer_price' => '25.00'])->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'Admin']));
        $id = $this->postJson('/api/labour-templates', ['name' => 'Inspection', 'customer_price' => '25.00'])->assertCreated()->json('id');
        $this->putJson('/api/labour-templates/'.$id, ['name' => 'Inspection', 'customer_price' => '9999999'])->assertUnprocessable();
        $this->deleteJson('/api/labour-templates/'.$id)->assertNoContent();
        $this->assertNull(LabourTemplate::find($id));
    }

    public function test_clients_cannot_access_the_mechanic_workflow(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'User']));
        foreach (['dashboard', 'labour-templates', 'orders?paginated=1&active=1'] as $path) {
            $this->getJson('/api/'.$path)->assertForbidden();
        }
    }

    public function test_dashboard_statistics_cover_more_than_the_visible_orders(): void
    {
        $this->staff();
        OrderFactory::new()->count(24)->create(['status' => 'In Progress']);
        $this->getJson('/api/dashboard')->assertOk()->assertJsonCount(20, 'orders')->assertJsonPath('counts.In Progress', 24);
    }
}
