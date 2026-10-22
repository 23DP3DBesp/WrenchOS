<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\OrderActivity;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AdminOverviewTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_overview_shows_operational_metrics_without_sensitive_settings(): void
    {
        $client = Client::factory()->create();
        $user = User::factory()->create(['role' => 'User', 'client_id' => null]);
        $mechanic = User::factory()->create(['role' => 'Mechanic']);
        $admin = User::factory()->create(['role' => 'Admin']);
        Vehicle::factory()->create(['client_id' => null]);
        OrderActivity::query()->create(['order_number' => 42, 'actor' => 'Mechanic', 'event' => 'created', 'car' => 'Car', 'plate' => 'AB-1234']);
        $this->actingAs($admin)->getJson('/api/admin/overview')->assertOk()
            ->assertJsonPath('metrics.users', 3)
            ->assertJsonPath('metrics.mechanics', 1)
            ->assertJsonPath('metrics.unlinked_client_accounts', 1)
            ->assertJsonPath('metrics.unlinked_clients', 1)
            ->assertJsonPath('metrics.vehicles_without_owner', 1)
            ->assertJsonPath('recent_activity.0.order_number', 42)
            ->assertJsonPath('health.pending_migrations', 0)
            ->assertJsonMissingPath('workshop.email');
        $this->assertDatabaseHas('users', ['id' => $user->id, 'role' => 'User']);
        $this->assertDatabaseHas('users', ['id' => $mechanic->id, 'role' => 'Mechanic']);
        $this->assertDatabaseHas('clients', ['id' => $client->id]);
    }

    public function test_only_admins_can_access_admin_overview(): void
    {
        foreach (['User', 'Mechanic'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))
                ->getJson('/api/admin/overview')->assertForbidden();
        }
    }

    public function test_admin_can_manage_accounts_and_secrets_are_excluded_from_audit(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);
        $target = User::factory()->create(['role' => 'Mechanic']);
        $client = Client::factory()->create();
        $this->actingAs($admin)->patchJson('/api/users/'.$target->id, ['role' => 'User', 'client_id' => null])->assertUnprocessable()->assertJsonValidationErrors('client_id');
        $this->actingAs($admin)->patchJson('/api/users/'.$target->id, ['role' => 'User', 'client_id' => $client->id])->assertOk()->assertJsonPath('role', 'User');
        $this->patchJson('/api/users/'.$target->id, ['is_active' => false])->assertOk()->assertJsonPath('is_active', false);
        $this->postJson('/api/users/'.$target->id.'/reset-password')->assertConflict();
        $this->patchJson('/api/users/'.$target->id, ['is_active' => true])->assertOk();
        $response = $this->postJson('/api/users/'.$target->id.'/reset-password')->assertOk()->assertJsonStructure(['temporary_password']);
        $this->assertDatabaseHas('admin_audit_events', ['target_user_id' => $target->id, 'action' => 'account.password_reset']);
        $this->getJson('/api/admin/audit')->assertOk()->assertJsonPath('data.0.action', 'account.password_reset')->assertJsonMissingPath('data.0.details.temporary_password');
        $this->assertGreaterThan(12, strlen($response->json('temporary_password')));
        $this->actingAs($target->fresh())->getJson('/api/portal')->assertOk();
    }

    public function test_last_admin_cannot_be_demoted_or_suspended(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);
        $this->actingAs($admin)->patchJson('/api/users/'.$admin->id, ['role' => 'Mechanic'])->assertConflict();
        $this->patchJson('/api/users/'.$admin->id, ['is_active' => false])->assertConflict();
        $this->assertDatabaseHas('users', ['id' => $admin->id, 'role' => 'Admin', 'is_active' => true]);
    }

    public function test_user_management_filters_accounts_and_records_creation(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);
        $client = Client::factory()->create(['name' => 'Customer Alpha']);
        $linked = User::factory()->create(['name' => 'Alpha account', 'email' => 'alpha@example.test', 'role' => 'User', 'client_id' => $client->id]);
        User::factory()->create(['name' => 'Hidden mechanic', 'role' => 'Mechanic', 'is_active' => false]);
        $this->actingAs($admin)->getJson('/api/users?q=alpha&role=User&active=1')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $linked->id)
            ->assertJsonPath('data.0.client.name', 'Customer Alpha');
        $response = $this->postJson('/api/users', [
            'name' => 'New mechanic', 'email' => 'mechanic@example.test', 'password' => 'SecureMechanic123', 'role' => 'Mechanic',
        ])->assertCreated();
        $this->getJson('/api/admin/audit')->assertOk()->assertJsonFragment(['action' => 'account.created']);
        $this->assertDatabaseHas('admin_audit_events', ['target_user_id' => $response->json('id'), 'action' => 'account.created']);
    }

    public function test_admin_cannot_reset_own_password_or_change_own_privileges(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);
        $this->actingAs($admin)->postJson('/api/users/'.$admin->id.'/reset-password')->assertConflict();
        $this->patchJson('/api/users/'.$admin->id, ['role' => 'Mechanic'])->assertConflict();
        $this->assertDatabaseMissing('admin_audit_events', ['target_user_id' => $admin->id, 'action' => 'account.password_reset']);
    }

    public function test_suspended_accounts_cannot_sign_in_or_use_role_routes(): void
    {
        $user = User::factory()->create(['role' => 'Mechanic', 'is_active' => false, 'password' => 'WorkshopTest123']);
        $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'WorkshopTest123'])->assertUnprocessable();
        $this->actingAs($user)->getJson('/api/dashboard')->assertForbidden();
    }
}
