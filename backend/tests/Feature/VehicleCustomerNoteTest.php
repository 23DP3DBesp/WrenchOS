<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class VehicleCustomerNoteTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_client_can_edit_a_vehicle_note_visible_in_the_staff_vehicle_profile(): void
    {
        $client = Client::factory()->create();
        $vehicle = Vehicle::factory()->create(['client_id' => $client->id]);
        $user = User::factory()->create(['role' => 'User', 'client_id' => $client->id]);
        $this->actingAs($user)->patchJson("/api/portal/vehicles/{$vehicle->id}/note", [
            'note' => 'Something knocks near the left rear wheel',
        ])->assertOk()->assertJsonPath('customer_note', 'Something knocks near the left rear wheel')
            ->assertJsonPath('id', $vehicle->id);
        $this->getJson('/api/portal')->assertOk()->assertJsonPath('0.customer_note', 'Something knocks near the left rear wheel');

        $this->actingAs(User::factory()->create(['role' => 'Admin']))->getJson('/api/admin/overview')
            ->assertOk()->assertJsonPath('metrics.vehicles_with_customer_notes', 1);

        $mechanic = User::factory()->create(['role' => 'Mechanic']);
        $this->actingAs($mechanic)->getJson("/api/vehicles/{$vehicle->id}")
            ->assertOk()->assertJsonPath('customer_note', 'Something knocks near the left rear wheel')
            ->assertJsonPath('customer_note_updated_at', fn ($value) => is_string($value));

        $this->actingAs($user->fresh())->patchJson("/api/portal/vehicles/{$vehicle->id}/note", ['note' => 'Brake warning appears sometimes'])
            ->assertOk()->assertJsonPath('customer_note', 'Brake warning appears sometimes');
        $this->assertDatabaseHas('vehicles', ['id' => $vehicle->id, 'customer_note' => 'Brake warning appears sometimes']);
    }

    public function test_client_cannot_view_or_edit_a_vehicle_note_they_do_not_own(): void
    {
        $owner = Client::factory()->create();
        $vehicle = Vehicle::factory()->create(['client_id' => $owner->id, 'customer_note' => 'Private customer symptom']);
        $this->actingAs(User::factory()->create(['role' => 'User', 'client_id' => Client::factory()->create()->id]))
            ->patchJson("/api/portal/vehicles/{$vehicle->id}/note", ['note' => 'Take over this car'])
            ->assertNotFound();
        $this->assertDatabaseHas('vehicles', ['id' => $vehicle->id, 'customer_note' => 'Private customer symptom']);
    }

    public function test_blank_note_clears_existing_note_and_note_prevents_accidental_vehicle_deletion(): void
    {
        $client = Client::factory()->create();
        $vehicle = Vehicle::factory()->create(['client_id' => $client->id]);
        $user = User::factory()->create(['role' => 'User', 'client_id' => $client->id]);
        $this->actingAs($user)->patchJson("/api/portal/vehicles/{$vehicle->id}/note", ['note' => 'Current symptom'])
            ->assertOk();
        $this->actingAs(User::factory()->create(['role' => 'Admin']))
            ->deleteJson("/api/vehicles/{$vehicle->id}")->assertConflict();
        $this->actingAs($user->fresh())->patchJson("/api/portal/vehicles/{$vehicle->id}/note", ['note' => '   '])
            ->assertOk()->assertJsonPath('customer_note', null);
        $this->assertDatabaseHas('vehicles', ['id' => $vehicle->id, 'customer_note' => null, 'customer_note_updated_at' => null]);
    }
}
