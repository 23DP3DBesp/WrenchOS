<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\OrderNote;
use App\Models\User;
use App\Models\Vehicle;
use Database\Factories\OrderFactory;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class OrderNoteTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_note_records_real_author_and_timestamp_and_preserves_text(): void
    {
        $staff = User::factory()->create(['role' => 'Mechanic']);
        $this->actingAs($staff);
        $order = OrderFactory::new()->create();
        $other = OrderFactory::new()->create();
        $this->freezeTime();
        $response = $this->postJson('/api/orders/'.$order->id.'/notes', ['body' => "Line one\n<script>alert(1)</script>", 'user_id' => 999, 'author_name' => 'Spoof', 'order_id' => $other->id, 'created_at' => '2000-01-01'])->assertCreated()->assertJsonPath('user_id', $staff->id)->assertJsonPath('author_name', $staff->name)->assertJsonPath('order_id', $order->id);
        $note = OrderNote::findOrFail($response->json('id'));
        $this->assertSame(now()->toDateTimeString(), $note->created_at->toDateTimeString());
        $this->assertSame("Line one\n<script>alert(1)</script>", $note->body);
        $this->getJson('/api/orders/'.$order->id.'/notes')->assertOk()->assertJsonCount(1, 'data')->assertJsonMissingPath('data.0.password');
        $this->getJson('/api/orders/'.$other->id.'/notes')->assertJsonCount(0, 'data');
    }

    public function test_invalid_notes_are_not_saved(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'Mechanic']));
        $order = OrderFactory::new()->create();
        foreach (['', '   ', str_repeat('x', 5001), ['invalid']] as $body) {
            $this->postJson('/api/orders/'.$order->id.'/notes', ['body' => $body])->assertUnprocessable()->assertJsonValidationErrors('body');
        }
        $this->assertDatabaseCount('order_notes', 0);
    }

    public function test_guests_and_clients_cannot_read_or_write_notes(): void
    {
        $note = OrderNote::factory()->create();
        $url = '/api/orders/'.$note->order_id.'/notes';
        $this->getJson($url)->assertUnauthorized();
        $this->actingAs(User::factory()->create(['role' => 'User']));
        $this->getJson($url)->assertForbidden();
        $this->postJson($url, ['body' => 'Bad'])->assertForbidden();
        $this->deleteJson($url.'/'.$note->id)->assertForbidden();
    }

    public function test_only_author_or_admin_can_delete_and_cross_order_access_is_rejected(): void
    {
        $staff = User::factory()->create(['role' => 'Mechanic']);
        $this->actingAs($staff);
        $note = OrderNote::factory()->create();
        $other = OrderFactory::new()->create();
        $this->deleteJson('/api/orders/'.$note->order_id.'/notes/'.$note->id)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'Admin']));
        $this->deleteJson('/api/orders/'.$other->id.'/notes/'.$note->id)->assertNotFound();
        $this->deleteJson('/api/orders/'.$note->order_id.'/notes/'.$note->id)->assertNoContent();
        $own = OrderNote::factory()->create(['user_id' => $staff->id]);
        $this->actingAs($staff);
        $this->deleteJson('/api/orders/'.$own->order_id.'/notes/'.$own->id)->assertNoContent();
    }

    public function test_notes_are_paginated_newest_first_and_deleted_with_order(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'Mechanic']));
        $order = OrderFactory::new()->create();
        $notes = OrderNote::factory()->count(21)->create(['order_id' => $order->id]);
        $this->getJson('/api/orders/'.$order->id.'/notes')->assertJsonCount(20, 'data')->assertJsonPath('data.0.id', $notes->last()->id);
        $this->getJson('/api/orders/'.$order->id.'/notes?page=2')->assertJsonCount(1, 'data');
        $this->actingAs(User::factory()->create(['role' => 'Admin']));
        $this->deleteJson('/api/orders/'.$order->id)->assertNoContent();
        $this->assertDatabaseCount('order_notes', 0);
    }

    public function test_client_portal_does_not_serialize_internal_notes(): void
    {
        $client = Client::factory()->create();
        $car = Vehicle::factory()->create(['client_id' => $client->id]);
        $order = OrderFactory::new()->create(['client_id' => $client->id, 'vehicle_id' => $car->id]);
        OrderNote::factory()->create(['order_id' => $order->id, 'body' => 'Private workshop discussion']);
        $this->actingAs(User::factory()->create(['role' => 'User', 'client_id' => $client->id]));
        $response = $this->getJson('/api/portal')->assertOk()->assertJsonMissingPath('0.orders.0.notes');
        $this->assertStringNotContainsString('Private workshop discussion', $response->getContent());
    }
}
