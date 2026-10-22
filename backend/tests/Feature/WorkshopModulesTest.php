<?php

namespace Tests\Feature;

use App\Models\OrderActivity;
use App\Models\OrderPart;
use App\Models\User;
use Database\Factories\OrderFactory;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class WorkshopModulesTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function booking(): array
    {
        return ['title' => 'Inspection', 'customer' => 'Client', 'bay' => '1', 'starts_at' => '2026-10-07T09:00:00+03:00', 'ends_at' => '2026-10-07T10:00:00+03:00', 'status' => 'Scheduled'];
    }

    public function test_new_modules_enforce_roles(): void
    {
        foreach (['settings', 'activity', 'appointments?date=2026-10-07', 'documents', 'reports?from=2026-10-01&to=2026-10-31'] as $path) {
            $this->getJson('/api/'.$path)->assertUnauthorized();
        }
        $this->actingAs(User::factory()->create(['role' => 'User']));
        foreach (['settings', 'activity', 'appointments?date=2026-10-07', 'documents', 'reports?from=2026-10-01&to=2026-10-31'] as $path) {
            $this->getJson('/api/'.$path)->assertForbidden();
        }
        $this->actingAs(User::factory()->create(['role' => 'Mechanic']));
        $this->getJson('/api/settings')->assertOk();
        $this->putJson('/api/settings', ['name' => 'Unauthorized'])->assertForbidden();
        $this->getJson('/api/reports?from=2026-10-01&to=2026-10-31')->assertForbidden();
        $this->getJson('/api/reports/export?from=2026-10-01&to=2026-10-31')->assertForbidden();
    }

    public function test_calendar_prevents_overlaps_but_allows_adjacent_times_and_other_bays(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'Mechanic']));
        $this->postJson('/api/appointments', $this->booking())->assertCreated();
        $this->postJson('/api/appointments', [...$this->booking(), 'starts_at' => '2026-10-07T09:30:00+03:00'])->assertUnprocessable()->assertJsonValidationErrors('starts_at');
        $this->postJson('/api/appointments', [...$this->booking(), 'starts_at' => '2026-10-07T10:00:00+03:00', 'ends_at' => '2026-10-07T11:00:00+03:00'])->assertCreated();
        $this->postJson('/api/appointments', [...$this->booking(), 'bay' => '2'])->assertCreated();
        $this->getJson('/api/appointments?date=2026-10-07')->assertOk()->assertJsonPath('total', 3)->assertJsonPath('data.0.starts_at', '2026-10-07T06:00:00.000000Z');
    }

    public function test_cancellation_releases_bay_and_stale_update_is_rejected(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'Admin']));
        $id = $this->postJson('/api/appointments', $this->booking())->assertCreated()->json('id');
        $this->putJson('/api/appointments/'.$id, [...$this->booking(), 'version' => 1, 'status' => 'Cancelled'])->assertOk()->assertJsonPath('version', 2);
        $this->putJson('/api/appointments/'.$id, [...$this->booking(), 'version' => 1])->assertConflict();
        $this->postJson('/api/appointments', $this->booking())->assertCreated();
        $this->getJson('/api/appointments?date=2026-10-07&active=1')->assertJsonPath('total', 1);
    }

    public function test_calendar_rejects_invalid_dates_and_oversized_bookings(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'Mechanic']));
        $this->postJson('/api/appointments', [...$this->booking(), 'ends_at' => '2026-10-07T08:00:00+03:00'])->assertUnprocessable();
        $this->postJson('/api/appointments', [...$this->booking(), 'ends_at' => '2026-10-09T08:00:00+03:00'])->assertUnprocessable();
        $this->getJson('/api/appointments?date=not-a-date')->assertUnprocessable();
    }

    public function test_admin_settings_persist_and_validate_timezone(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'Admin']));
        $this->putJson('/api/settings', ['name' => 'Workshop', 'timezone' => 'Europe/Riga', 'phone' => '+371 12345678'])->assertOk()->assertJsonPath('name', 'Workshop');
        $this->getJson('/api/settings')->assertJsonPath('phone', '+371 12345678')->assertJsonMissingPath('schedule_version');
        $this->putJson('/api/settings', ['name' => 'Workshop', 'timezone' => 'invalid'])->assertUnprocessable();
    }

    public function test_document_excludes_internal_notes_and_purchase_prices(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'Mechanic']));
        $order = OrderFactory::new()->create(['description' => 'PRIVATE WORKSHOP NOTE']);
        OrderPart::factory()->create(['order_id' => $order->id, 'note' => 'PRIVATE PART NOTE', 'purchase_price' => '10.00', 'customer_price' => '15.00']);
        $response = $this->getJson('/api/documents/'.$order->id)->assertOk()->assertJsonPath('parts.0.customer_price', '15.00');
        $this->assertStringNotContainsString('PRIVATE', $response->getContent());
        $this->assertStringNotContainsString('purchase_price', $response->getContent());
        $this->getJson('/api/documents?q='.$order->id)->assertJsonPath('total', 1);
    }

    public function test_reports_use_completion_dates_and_ignore_cancelled_orders(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'Admin']));
        $order = OrderFactory::new()->create(['status' => 'Completed', 'price' => 150, 'completed_at' => '2026-10-07 09:00:00']);
        OrderPart::factory()->create(['order_id' => $order->id, 'purchase_price' => '40.00']);
        OrderFactory::new()->create(['status' => 'Cancelled', 'price' => 900, 'completed_at' => '2026-10-07 09:00:00']);
        OrderFactory::new()->create(['status' => 'Completed', 'price' => 900, 'completed_at' => '2026-10-08 09:00:00']);
        $this->getJson('/api/reports?from=2026-10-07&to=2026-10-07')->assertOk()->assertJsonPath('summary.completed', 1)->assertJsonPath('summary.total', '150.00')->assertJsonPath('summary.purchase', '40.00')->assertJsonPath('summary.contribution', '110.00');
        $this->getJson('/api/reports?from=2025-01-01&to=2026-10-07')->assertUnprocessable();
    }

    public function test_csv_neutralizes_spreadsheet_formulas(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'Admin']));
        OrderFactory::new()->create(['customer' => '=1+1', 'status' => 'Completed', 'completed_at' => '2026-10-07 09:00:00']);
        $response = $this->get('/api/reports/export?from=2026-10-07&to=2026-10-07')->assertOk()->assertDownload('wrenchos-report-2026-10-07-2026-10-07.csv');
        $this->assertStringContainsString("'=1+1", $response->streamedContent());
    }

    public function test_order_activity_preserves_actor_and_deleted_order_number(): void
    {
        $user = User::factory()->create(['role' => 'Mechanic']);
        $this->actingAs($user);
        $order = OrderFactory::new()->create();
        $this->patchJson('/api/orders/'.$order->id.'/status', ['status' => 'In Progress'])->assertOk();
        $this->getJson('/api/activity')->assertOk()->assertJsonPath('data.0.event', 'Status changed')->assertJsonPath('data.0.actor', $user->name)->assertJsonPath('data.0.from_status', 'Waiting');
        $this->actingAs(User::factory()->create(['role' => 'Admin']));
        $this->deleteJson('/api/orders/'.$order->id)->assertNoContent();
        $entry = OrderActivity::latest('id')->firstOrFail();
        $this->assertNull($entry->order_id);
        $this->assertSame($order->id, $entry->order_number);
        $this->assertSame('Order deleted', $entry->event);
    }
}
