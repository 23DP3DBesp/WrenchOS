<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\ServiceMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PlatformManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_creator_can_search_and_update_services_and_create_one_with_an_admin(): void
    {
        $creator = $this->creator();
        $admin = User::factory()->create(['role' => 'User']);

        $this->actingAs($creator)->postJson('/api/platform/services', [
            'name' => 'Baltic Auto',
            'country_code' => 'lv',
            'contact_email' => 'shop@example.test',
            'admin_email' => $admin->email,
        ])->assertCreated()->assertJsonPath('name', 'Baltic Auto');

        $service = Service::query()->where('name', 'Baltic Auto')->firstOrFail();
        $this->assertDatabaseHas('service_memberships', [
            'service_id' => $service->id,
            'user_id' => $admin->id,
            'role' => 'service_admin',
            'status' => 'active',
        ]);
        $this->assertDatabaseHas('workshop_settings', ['service_id' => $service->id, 'name' => 'Baltic Auto']);
        $this->actingAs($admin)->getJson('/api/auth/me')->assertOk()->assertJsonPath('role', 'Admin');
        $this->actingAs($admin)->getJson('/api/dashboard', ['X-Service-Id' => (string) $service->id])->assertOk();

        $this->actingAs($creator)->getJson('/api/platform/services?q=Baltic')
            ->assertOk()->assertJsonPath('data.0.id', $service->id);
        $this->actingAs($creator)->patchJson('/api/platform/services/'.$service->id, [
            'operational_status' => 'suspended',
            'approval_status' => 'rejected',
        ])->assertOk()->assertJsonPath('operational_status', 'suspended')->assertJsonPath('approval_status', 'rejected');

        $this->assertDatabaseHas('platform_audit_events', ['action' => 'service.created', 'target_id' => $service->id]);
        $this->assertDatabaseHas('platform_audit_events', ['action' => 'service.updated', 'target_id' => $service->id]);
    }

    public function test_service_archive_preserves_records_and_restore_reenables_access(): void
    {
        $creator = $this->creator();
        $admin = User::factory()->create(['role' => 'User']);
        $service = Service::factory()->create(['approval_status' => 'approved']);
        ServiceMembership::factory()->create(['service_id' => $service->id, 'user_id' => $admin->id, 'role' => 'service_admin']);
        DB::table('clients')->insert([
            'service_id' => $service->id,
            'name' => 'Preserved client',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($creator)->deleteJson('/api/platform/services/'.$service->id, ['confirmation' => $service->name])
            ->assertOk();
        $this->assertSoftDeleted('services', ['id' => $service->id]);
        $this->assertDatabaseHas('clients', ['service_id' => $service->id, 'name' => 'Preserved client']);
        $this->actingAs($admin)->getJson('/api/labour-templates', ['X-Service-Id' => (string) $service->id])->assertNotFound();

        $this->actingAs($creator)->postJson('/api/platform/services/'.$service->id.'/restore', ['confirmation' => $service->name])
            ->assertOk();
        $this->assertDatabaseHas('services', ['id' => $service->id, 'deleted_at' => null, 'operational_status' => 'active']);
        $this->assertDatabaseHas('service_memberships', ['user_id' => $admin->id, 'service_id' => $service->id, 'status' => 'active']);
        $this->actingAs($admin)->getJson('/api/labour-templates', ['X-Service-Id' => (string) $service->id])->assertOk();
    }

    public function test_permanent_deletion_requires_archived_empty_service_and_exact_name_confirmation(): void
    {
        $creator = $this->creator();
        $service = Service::factory()->create();

        $this->actingAs($creator)->deleteJson('/api/platform/services/'.$service->id, ['confirmation' => $service->name])->assertOk();
        $this->actingAs($creator)->deleteJson('/api/platform/services/'.$service->id.'/permanent', ['confirmation' => 'wrong'])
            ->assertUnprocessable();
        $this->actingAs($creator)->deleteJson('/api/platform/services/'.$service->id.'/permanent', ['confirmation' => $service->name])
            ->assertOk();
        $this->assertDatabaseMissing('services', ['id' => $service->id]);
        $this->assertDatabaseHas('platform_audit_events', ['action' => 'service.permanently_deleted', 'target_id' => $service->id]);
    }

    public function test_service_with_client_records_cannot_be_permanently_deleted(): void
    {
        $creator = $this->creator();
        $service = Service::factory()->create();
        DB::table('clients')->insert([
            'service_id' => $service->id,
            'name' => 'Do not erase',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->actingAs($creator)->deleteJson('/api/platform/services/'.$service->id, ['confirmation' => $service->name])->assertOk();

        $this->actingAs($creator)->deleteJson('/api/platform/services/'.$service->id.'/permanent', ['confirmation' => $service->name])
            ->assertUnprocessable();
        $this->assertSoftDeleted('services', ['id' => $service->id]);
        $this->assertDatabaseHas('clients', ['service_id' => $service->id, 'name' => 'Do not erase']);
    }

    public function test_creator_can_inspect_scoped_service_records_and_access_is_audited(): void
    {
        $creator = $this->creator();
        $service = Service::factory()->create();
        $otherService = Service::factory()->create();
        DB::table('clients')->insert([
            ['service_id' => $service->id, 'name' => 'Visible in selected service', 'email' => 'one@example.test', 'created_at' => now(), 'updated_at' => now()],
            ['service_id' => $otherService->id, 'name' => 'Different service', 'email' => 'two@example.test', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->actingAs($creator)->getJson('/api/platform/services/'.$service->id.'/records?type=clients')
            ->assertOk()
            ->assertJsonPath('records.total', 1)
            ->assertJsonPath('records.data.0.name', 'Visible in selected service');
        $this->assertDatabaseHas('platform_audit_events', [
            'action' => 'service.records_viewed',
            'target_id' => $service->id,
        ]);
    }

    public function test_password_reset_rotates_password_and_removes_active_web_sessions(): void
    {
        $creator = $this->creator();
        $user = User::factory()->create(['role' => 'User']);
        DB::table('sessions')->insert([
            'id' => 'platform-session-'.$user->id,
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
            'payload' => 'payload',
            'last_activity' => now()->timestamp,
        ]);

        $response = $this->actingAs($creator)->postJson('/api/platform/users/'.$user->id.'/reset-password')->assertOk();
        $temporaryPassword = $response->json('temporary_password');
        $this->assertIsString($temporaryPassword);
        $this->assertTrue(password_verify($temporaryPassword, $user->fresh()->password));
        $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
        $this->assertDatabaseHas('platform_audit_events', ['action' => 'user.password_reset', 'target_id' => $user->id]);
    }

    public function test_creator_can_manage_regular_users_and_memberships_but_cannot_change_system_accounts(): void
    {
        $creator = $this->creator();
        $service = Service::factory()->create();
        $admin = User::factory()->create(['role' => 'User']);
        $member = ServiceMembership::factory()->create([
            'service_id' => $service->id,
            'user_id' => $admin->id,
            'role' => 'employee',
            'status' => 'active',
        ]);
        $secondAdmin = User::factory()->create(['role' => 'User']);
        ServiceMembership::factory()->create([
            'service_id' => $service->id,
            'user_id' => $secondAdmin->id,
            'role' => 'service_admin',
            'status' => 'active',
        ]);

        $this->actingAs($creator)->getJson('/api/platform/users?q='.$admin->email)
            ->assertOk()->assertJsonPath('data.0.id', $admin->id);
        $this->actingAs($creator)->patchJson('/api/platform/memberships/'.$member->id, ['role' => 'service_admin'])
            ->assertOk()->assertJsonPath('role', 'service_admin');
        $this->actingAs($creator)->patchJson('/api/platform/memberships/'.$member->id, ['status' => 'suspended'])
            ->assertOk()->assertJsonPath('status', 'suspended');
        $this->actingAs($creator)->patchJson('/api/platform/memberships/'.$member->id, ['status' => 'active'])
            ->assertOk()->assertJsonPath('status', 'active');
        $this->actingAs($creator)->patchJson('/api/platform/users/'.$admin->id, ['is_active' => false])
            ->assertOk()->assertJsonPath('is_active', false);
        $this->assertDatabaseHas('service_memberships', ['id' => $member->id, 'status' => 'suspended']);

        $this->actingAs($creator)->patchJson('/api/platform/users/'.$creator->id, ['is_active' => false])->assertForbidden();
        $this->assertDatabaseHas('platform_audit_events', ['action' => 'membership.updated', 'target_id' => $member->id]);
    }

    public function test_creator_cannot_remove_a_service_last_active_admin(): void
    {
        $creator = $this->creator();
        $service = Service::factory()->create();
        $admin = User::factory()->create(['role' => 'User']);
        $membership = ServiceMembership::factory()->create([
            'service_id' => $service->id,
            'user_id' => $admin->id,
            'role' => 'service_admin',
            'status' => 'active',
        ]);

        $this->actingAs($creator)->patchJson('/api/platform/memberships/'.$membership->id, ['status' => 'revoked'])
            ->assertConflict();
        $this->actingAs($creator)->patchJson('/api/platform/users/'.$admin->id, ['is_active' => false])
            ->assertConflict();
        $this->assertDatabaseHas('service_memberships', ['id' => $membership->id, 'status' => 'active']);
    }

    public function test_non_creator_cannot_access_platform_management_endpoints(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);
        $this->actingAs($admin)->getJson('/api/platform/services')->assertForbidden();
        $this->actingAs($admin)->getJson('/api/platform/users')->assertForbidden();
        $this->actingAs($admin)->getJson('/api/platform/audit')->assertForbidden();
    }

    private function creator(): User
    {
        $creator = User::factory()->create(['role' => 'User']);
        $creator->system_role = User::SYSTEM_ROLE_PLATFORM_CREATOR;
        $creator->save();

        return $creator;
    }
}
