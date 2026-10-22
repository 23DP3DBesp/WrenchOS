<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformCreatorTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_platform_creator_can_read_global_platform_overview(): void
    {
        $creator = User::factory()->create(['role' => 'User']);
        $creator->system_role = User::SYSTEM_ROLE_PLATFORM_CREATOR;
        $creator->save();
        $serviceAdmin = User::factory()->create(['role' => 'Admin']);
        Service::factory()->create(['approval_status' => 'pending']);
        Service::factory()->create(['approval_status' => 'approved', 'operational_status' => 'suspended']);

        $this->actingAs($creator)->getJson('/api/platform/overview')
            ->assertOk()
            ->assertJsonPath('services.total', 3)
            ->assertJsonPath('services.pending', 1)
            ->assertJsonPath('services.approved', 2)
            ->assertJsonPath('services.suspended', 1);

        $this->actingAs($serviceAdmin)
            ->getJson('/api/platform/overview')
            ->assertForbidden();
    }

    public function test_platform_creator_can_use_platform_features_without_mfa_fields(): void
    {
        $creator = User::factory()->create(['role' => 'User']);
        $creator->forceFill(['system_role' => User::SYSTEM_ROLE_PLATFORM_CREATOR])->save();

        $this->actingAs($creator)->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonMissingPath('mfa_enabled')
            ->assertJsonMissingPath('mfa_setup_required');
        $this->actingAs($creator)->getJson('/api/platform/overview')->assertOk();
    }

    public function test_platform_creator_login_ignores_legacy_mfa_setting(): void
    {
        $creator = User::factory()->create(['role' => 'User', 'password' => 'CreatorPassword123']);
        $creator->forceFill([
            'system_role' => User::SYSTEM_ROLE_PLATFORM_CREATOR,
            'mfa_secret' => 'JBSWY3DPEHPK3PXP',
            'mfa_enabled_at' => now(),
        ])->save();

        $this->postJson('/api/auth/login', ['email' => $creator->email, 'password' => 'CreatorPassword123'])
            ->assertOk()
            ->assertJsonPath('role', 'Admin')
            ->assertJsonMissingPath('mfa_enabled')
            ->assertJsonMissingPath('mfa_setup_required');
        $this->assertAuthenticatedAs($creator, 'web');
    }

    public function test_platform_creator_has_no_implicit_service_membership_or_admin_access(): void
    {
        $creator = User::factory()->create(['role' => 'User']);
        $creator->system_role = User::SYSTEM_ROLE_PLATFORM_CREATOR;
        $creator->save();

        $this->actingAs($creator)->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('system_role', User::SYSTEM_ROLE_PLATFORM_CREATOR)
            ->assertJsonPath('role', 'Admin');

        $this->assertDatabaseMissing('service_memberships', ['user_id' => $creator->id]);
        $this->actingAs($creator)->getJson('/api/dashboard')->assertForbidden();
    }

    public function test_creator_has_service_admin_access_after_selecting_a_service(): void
    {
        $creator = User::factory()->create(['role' => 'User']);
        $creator->system_role = User::SYSTEM_ROLE_PLATFORM_CREATOR;
        $creator->save();
        $service = Service::query()->firstOrFail();
        $headers = ['X-Service-Id' => (string) $service->id];

        $this->actingAs($creator)->withHeaders($headers)->getJson('/api/dashboard')->assertOk();
        $this->withHeaders($headers)->getJson('/api/users')->assertOk();
        $this->withHeaders($headers)->putJson('/api/settings', [
            'name' => 'Creator workspace test',
            'timezone' => 'Europe/Riga',
        ])->assertOk();
        $this->withHeaders($headers)->getJson('/api/platform/overview')->assertOk();

        $this->assertDatabaseMissing('service_memberships', ['user_id' => $creator->id]);
    }

    public function test_cli_bootstrap_creates_only_one_creator_without_service_membership(): void
    {
        $this->artisan('wrench:platform-creator')
            ->expectsQuestion('Name', 'Platform Owner')
            ->expectsQuestion('Email address', 'owner@wrench.test')
            ->expectsQuestion('Password (12+ characters, letters and numbers)', 'StrongPlatform123')
            ->expectsQuestion('Confirm password', 'StrongPlatform123')
            ->expectsOutputToContain('Platform creator created.')
            ->assertExitCode(0);

        $creator = User::query()->where('email', 'owner@wrench.test')->firstOrFail();
        $this->assertSame(User::SYSTEM_ROLE_PLATFORM_CREATOR, $creator->system_role);
        $this->assertTrue($creator->is_active);
        $this->assertTrue($creator->serviceMemberships()->doesntExist());
        $this->assertTrue(password_verify('StrongPlatform123', $creator->password));

        $this->artisan('wrench:platform-creator')->assertExitCode(1);
        $this->assertSame(1, User::query()->where('system_role', User::SYSTEM_ROLE_PLATFORM_CREATOR)->count());
    }
}
