<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\LabourTemplate;
use App\Models\Service;
use App\Models\ServiceMembership;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class ServiceFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_existing_installation_has_one_approved_legacy_service(): void
    {
        $service = Service::query()->sole();

        $this->assertSame('approved', $service->approval_status);
        $this->assertSame('active', $service->operational_status);
        $this->assertSame('LV', $service->country_code);
    }

    public function test_membership_is_related_to_one_user_and_one_service(): void
    {
        $service = Service::factory()->create();
        $user = User::factory()->create();

        $membership = ServiceMembership::factory()->for($service)->for($user)->create([
            'role' => 'service_admin',
        ]);

        $this->assertTrue($service->memberships()->whereKey($membership->id)->exists());
        $this->assertSame($user->id, $membership->user->id);
        $this->assertSame($service->id, $membership->service->id);
    }

    public function test_user_cannot_have_duplicate_membership_in_the_same_service(): void
    {
        $membership = ServiceMembership::factory()->create();

        $this->expectException(QueryException::class);

        ServiceMembership::factory()->create([
            'service_id' => $membership->service_id,
            'user_id' => $membership->user_id,
        ]);
    }

    public function test_new_service_records_and_vehicles_are_associated_with_the_legacy_service(): void
    {
        $service = Service::defaultForLegacyWorkspace();
        $client = Client::factory()->create();
        $vehicle = Vehicle::factory()->create();

        $this->assertSame($service->id, $client->service_id);
        $this->assertTrue($vehicle->services()->whereKey($service->id)->exists());
    }

    public function test_driver_accounts_are_platform_wide_and_service_writes_fail_closed_without_context(): void
    {
        Service::factory()->create();
        $client = Client::factory()->create();
        $this->assertNull($client->service_id);

        $this->expectException(LogicException::class);

        LabourTemplate::create(['name' => 'Brake check', 'customer_price' => 25]);
    }
}
