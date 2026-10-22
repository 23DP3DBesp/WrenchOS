<?php

namespace Tests\Feature;

use App\Models\PlatformAuditEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformAuditControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_creator_can_export_platform_audit_as_a_downloadable_csv(): void
    {
        $creator = User::factory()->create(['role' => 'User']);
        $creator->system_role = User::SYSTEM_ROLE_PLATFORM_CREATOR;
        $creator->save();
        PlatformAuditEvent::query()->create([
            'actor_id' => $creator->id,
            'action' => 'service.archived',
            'target_type' => 'Service',
            'target_id' => 25,
            'request_id' => '8029d277-4147-4e42-8b9e-4a4dad0b3ef4',
            'ip_address' => '127.0.0.1',
            'details' => ['name' => '=SUM(A1:A2)'],
        ]);

        $response = $this->actingAs($creator)->get('/api/platform/audit/export')->assertOk();

        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('service.archived', $response->streamedContent());
        $this->assertStringContainsString("'=SUM(A1:A2)", $response->streamedContent());
        $this->assertDatabaseHas('platform_audit_events', ['action' => 'audit.exported', 'actor_id' => $creator->id]);
    }

    public function test_service_admin_cannot_export_global_platform_audit(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);

        $this->actingAs($admin)->get('/api/platform/audit/export')->assertForbidden();
    }
}
