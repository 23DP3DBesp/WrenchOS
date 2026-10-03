<?php

namespace Tests\Feature;

use App\Models\OrderLabour;
use App\Models\User;
use Database\Factories\OrderFactory;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class OrderLabourTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role' => 'Mechanic']));
    }

    public function test_work_can_be_created_updated_and_deleted_without_altering_manual_total(): void
    {
        $order = OrderFactory::new()->create(['price' => 120]);
        $result = $this->postJson("/api/orders/{$order->id}/labours", ['name' => 'Oil change', 'customer_price' => '30.50', 'note' => 'Completed']);
        $result->assertCreated()->assertJsonPath('customer_price', '30.50');
        $id = $result->json('id');
        $this->assertDatabaseHas('order_labours', ['id' => $id, 'name' => 'Oil change', 'customer_price' => 30.5]);
        $this->putJson("/api/orders/{$order->id}/labours/{$id}", ['name' => 'Oil service', 'customer_price' => 0, 'note' => null])->assertOk()->assertJsonPath('customer_price', '0.00');
        $this->assertDatabaseHas('order_labours', ['id' => $id, 'name' => 'Oil service', 'note' => null]);
        $this->getJson("/api/orders/{$order->id}/labours")->assertOk()->assertJsonCount(1);
        $this->deleteJson("/api/orders/{$order->id}/labours/{$id}")->assertNoContent();
        $this->assertDatabaseMissing('order_labours', ['id' => $id]);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'price' => 120]);
    }

    public function test_cross_order_access_is_rejected_and_unknown_fields_cannot_move_work(): void
    {
        $work = OrderLabour::factory()->create();
        $other = OrderFactory::new()->create();
        $this->getJson("/api/orders/{$other->id}/labours")->assertExactJson([]);
        $this->putJson("/api/orders/{$other->id}/labours/{$work->id}", ['name' => 'Wrong', 'customer_price' => 1])->assertNotFound();
        $this->deleteJson("/api/orders/{$other->id}/labours/{$work->id}")->assertNotFound();
        $this->putJson("/api/orders/{$work->order_id}/labours/{$work->id}", ['name' => 'Valid', 'customer_price' => 1, 'order_id' => $other->id])->assertOk();
        $this->assertDatabaseHas('order_labours', ['id' => $work->id, 'order_id' => $work->order_id, 'name' => 'Valid']);
    }

    public function test_validation_rejects_missing_fields_negative_prices_precision_and_text_limits(): void
    {
        $order = OrderFactory::new()->create();
        $this->postJson("/api/orders/{$order->id}/labours", [])->assertUnprocessable()->assertJsonValidationErrors(['name', 'customer_price']);
        foreach ([-1, '0.001', 'abc', '1000000.00'] as $price) {
            $this->postJson("/api/orders/{$order->id}/labours", ['name' => 'Work', 'customer_price' => $price])->assertUnprocessable()->assertJsonValidationErrors('customer_price');
        }
        $this->postJson("/api/orders/{$order->id}/labours", ['name' => str_repeat('a', 256), 'customer_price' => 1, 'note' => str_repeat('a', 2001)])->assertUnprocessable()->assertJsonValidationErrors(['name', 'note']);
        $this->assertDatabaseCount('order_labours', 0);
    }

    public function test_deleting_order_cascades_to_work(): void
    {
        $work = OrderLabour::factory()->create();
        $this->deleteJson("/api/orders/{$work->order_id}")->assertNoContent();
        $this->assertModelMissing($work);
    }
}
