<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Service;
use App\Models\ServiceMembership;
use App\Models\User;
use App\Models\Vehicle;
use Database\Factories\OrderFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_cannot_read_another_services_clients_orders_or_vehicles(): void
    {
        $serviceA = Service::defaultForLegacyWorkspace();
        $adminA = User::factory()->create(['role' => 'Admin']);
        $clientA = Client::factory()->create(['name' => 'Service A customer']);
        $vehicleA = Vehicle::factory()->create(['client_id' => $clientA->id, 'plate' => 'AA-1000']);
        $orderA = OrderFactory::new()->create(['vehicle_id' => $vehicleA->id, 'client_id' => $clientA->id]);

        $serviceB = Service::factory()->create(['approval_status' => 'approved']);
        $clientB = null;
        $vehicleB = null;
        $orderB = null;
        $adminB = null;
        $this->withinService($serviceB->id, function () use ($serviceB, $adminA, &$clientB, &$vehicleB, &$orderB, &$adminB): void {
            $clientB = Client::factory()->create(['name' => 'Service B customer']);
            $vehicleB = Vehicle::factory()->create(['client_id' => $clientB->id, 'plate' => 'BB-2000']);
            $orderB = OrderFactory::new()->create(['vehicle_id' => $vehicleB->id, 'client_id' => $clientB->id]);
            $orderB->parts()->create(['name' => 'B-Only Part', 'purchase_price' => 1, 'customer_price' => 2]);
            $adminB = User::factory()->create(['role' => 'Admin']);
            ServiceMembership::query()->create([
                'service_id' => $serviceB->id,
                'user_id' => $adminA->id,
                'role' => 'employee',
                'status' => 'active',
            ]);
        });

        $this->actingAs($adminA)->withHeader('X-Service-Id', (string) $serviceA->id)
            ->getJson('/api/clients')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Service A customer');
        $this->getJson('/api/clients/'.$clientB->id)->assertNotFound();
        $this->getJson('/api/orders')->assertOk()->assertJsonCount(1)->assertJsonPath('0.id', $orderA->id);
        $this->getJson('/api/orders/'.$orderB->id)->assertNotFound();
        $this->getJson('/api/vehicles')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.plate', 'AA-1000');
        $this->getJson('/api/vehicles/'.$vehicleB->id)->assertNotFound();
        $this->getJson('/api/orders/'.$orderB->id.'/attachments')->assertNotFound();
        $this->getJson('/api/item-suggestions?q=B-Only&kind=parts')->assertOk()->assertExactJson([]);
        $this->getJson('/api/users')->assertOk()->assertJsonMissing(['id' => $adminB->id]);
        $this->patchJson('/api/users/'.$adminB->id, ['is_active' => false])->assertNotFound();
        $this->withHeader('X-Service-Id', '999999')->getJson('/api/clients')->assertNotFound();

        $this->actingAs($adminB)->withHeader('X-Service-Id', (string) $serviceB->id)
            ->getJson('/api/clients')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Service B customer');
        $this->getJson('/api/users?user_id='.$adminA->id)->assertOk()->assertJsonPath('data.0.role', 'Mechanic');
        $this->patchJson('/api/users/'.$adminA->id, ['is_active' => false])->assertOk()->assertJsonPath('role', 'Mechanic')->assertJsonPath('is_active', false);
        $this->postJson('/api/users/'.$adminA->id.'/reset-password')->assertConflict();
        $this->assertDatabaseHas('users', ['id' => $adminA->id, 'role' => 'Admin', 'is_active' => true]);
        $this->assertDatabaseHas('service_memberships', ['service_id' => $serviceA->id, 'user_id' => $adminA->id, 'role' => 'service_admin', 'status' => 'active']);
        $this->assertDatabaseHas('service_memberships', ['service_id' => $serviceB->id, 'user_id' => $adminA->id, 'role' => 'employee', 'status' => 'suspended']);
        $this->assertSame($serviceA->id, $adminA->serviceMemberships()->where('service_id', $serviceA->id)->sole()->service_id);
    }

    public function test_authorization_uses_membership_role_for_the_selected_service(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);
        $serviceB = Service::factory()->create(['approval_status' => 'approved']);
        ServiceMembership::factory()->create([
            'service_id' => $serviceB->id,
            'user_id' => $admin->id,
            'role' => 'employee',
        ]);

        $this->actingAs($admin)->getJson('/api/orders')->assertConflict();
        $this->withHeader('X-Service-Id', (string) $serviceB->id)
            ->getJson('/api/admin/overview')->assertForbidden();
        $this->withHeader('X-Service-Id', (string) $serviceB->id)
            ->getJson('/api/orders')->assertOk();
    }

    public function test_pending_or_suspended_services_cannot_use_staff_routes(): void
    {
        $user = User::factory()->create(['role' => 'Admin']);
        $service = Service::factory()->create(['approval_status' => 'pending']);
        ServiceMembership::factory()->create([
            'service_id' => $service->id,
            'user_id' => $user->id,
            'role' => 'service_admin',
        ]);

        $this->actingAs($user)->withHeader('X-Service-Id', (string) $service->id)
            ->getJson('/api/orders')->assertNotFound();

        $service->update(['approval_status' => 'approved', 'operational_status' => 'suspended']);
        $this->getJson('/api/orders')->assertNotFound();
    }

    private function withinService(int $serviceId, callable $callback): void
    {
        $request = request();
        $previousServiceId = $request->attributes->get('service_id');
        $request->attributes->set('service_id', $serviceId);

        try {
            $callback();
        } finally {
            if ($previousServiceId === null) {
                $request->attributes->remove('service_id');
            } else {
                $request->attributes->set('service_id', $previousServiceId);
            }
        }
    }
}
