<?php

namespace Tests\Feature;

use App\Models\OrderPart;
use App\Models\User;
use Database\Factories\OrderFactory;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class OrderPartTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role' => 'Mechanic']));
    }

    public function test_parts_are_listed_only_for_the_selected_order_newest_first(): void
    {
        $order = OrderFactory::new()->create();
        $first = OrderPart::factory()->create(['order_id' => $order->id]);
        $last = OrderPart::factory()->create(['order_id' => $order->id]);
        OrderPart::factory()->create();

        $this->getJson("/api/orders/{$order->id}/parts")->assertOk()->assertJsonCount(2)
            ->assertJsonPath('0.id', $last->id)->assertJsonPath('1.id', $first->id)->assertJsonPath('0.margin', '23.00');
    }

    public function test_create_uses_parent_order_and_manual_prices_without_changing_order_total(): void
    {
        $order = OrderFactory::new()->create(['price' => 120]);
        $other = OrderFactory::new()->create();

        $response = $this->postJson("/api/orders/{$order->id}/parts", ['name' => 'Oil filter', 'purchase_price' => '10.10', 'customer_price' => '9.99', 'part_number' => 'OF-1', 'note' => 'Customer supplied discount', 'order_id' => $other->id, 'margin' => 999]);

        $response->assertCreated()->assertJsonPath('order_id', $order->id)->assertJsonPath('margin', '-0.11');
        $this->assertDatabaseHas('order_parts', ['id' => $response->json('id'), 'order_id' => $order->id, 'name' => 'Oil filter', 'purchase_price' => 10.10, 'customer_price' => 9.99, 'part_number' => 'OF-1']);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'price' => 120]);
    }

    public function test_edit_preserves_order_ownership_and_recalculates_margin(): void
    {
        $part = OrderPart::factory()->create(['part_number' => 'OLD', 'note' => 'Old note']);
        $other = OrderFactory::new()->create();

        $this->putJson("/api/orders/{$part->order_id}/parts/{$part->id}", ['name' => 'New name', 'purchase_price' => '0.10', 'customer_price' => '0.30', 'part_number' => null, 'note' => null, 'order_id' => $other->id])
            ->assertOk()->assertJsonPath('margin', '0.20')->assertJsonPath('part_number', null);

        $this->assertDatabaseHas('order_parts', ['id' => $part->id, 'order_id' => $part->order_id, 'name' => 'New name', 'note' => null, 'purchase_price' => 0.10, 'customer_price' => 0.30]);
    }

    #[TestWith(['PUT'])]
    #[TestWith(['DELETE'])]
    public function test_parts_cannot_be_modified_through_another_order(string $method): void
    {
        $part = OrderPart::factory()->create();
        $other = OrderFactory::new()->create();

        $this->json($method, "/api/orders/{$other->id}/parts/{$part->id}", ['name' => 'Wrong order', 'purchase_price' => 0, 'customer_price' => 0])->assertNotFound();

        $this->assertDatabaseHas('order_parts', ['id' => $part->id, 'name' => 'Front brake pads']);
    }

    public function test_delete_removes_only_the_selected_part(): void
    {
        $part = OrderPart::factory()->create();
        $other = OrderPart::factory()->create(['order_id' => $part->order_id]);

        $this->deleteJson("/api/orders/{$part->order_id}/parts/{$part->id}")->assertNoContent();

        $this->assertModelMissing($part);
        $this->assertModelExists($other);
    }

    public function test_deleting_order_removes_its_parts(): void
    {
        $part = OrderPart::factory()->create();
        $this->deleteJson("/api/orders/{$part->order_id}")->assertNoContent();
        $this->assertModelMissing($part);
    }

    #[TestWith(['purchase_price', '-0.01'])]
    #[TestWith(['purchase_price', '1000000.00'])]
    #[TestWith(['purchase_price', '1.001'])]
    #[TestWith(['purchase_price', 'abc'])]
    #[TestWith(['customer_price', '-1'])]
    #[TestWith(['customer_price', '1000000.00'])]
    #[TestWith(['customer_price', '0.001'])]
    #[TestWith(['customer_price', 'abc'])]
    #[TestWith(['name', ''])]
    #[TestWith(['name', ['wrong']])]
    public function test_invalid_part_is_rejected_without_writing(string $field, mixed $value): void
    {
        $order = OrderFactory::new()->create();
        $payload = ['name' => 'Filter', 'purchase_price' => '1.00', 'customer_price' => '2.00'];
        $payload[$field] = $value;

        $this->postJson("/api/orders/{$order->id}/parts", $payload)->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->assertDatabaseCount('order_parts', 0);
    }

    public function test_required_fields_and_text_limits_are_validated(): void
    {
        $order = OrderFactory::new()->create();
        $this->postJson("/api/orders/{$order->id}/parts", [])->assertUnprocessable()->assertJsonValidationErrors(['name', 'purchase_price', 'customer_price']);
        $this->postJson("/api/orders/{$order->id}/parts", ['name' => str_repeat('a', 256), 'purchase_price' => 0, 'customer_price' => 0, 'part_number' => str_repeat('a', 101), 'note' => str_repeat('a', 2001)])
            ->assertUnprocessable()->assertJsonValidationErrors(['name', 'part_number', 'note']);
        $this->assertDatabaseCount('order_parts', 0);
    }

    public function test_invalid_update_preserves_existing_part(): void
    {
        $part = OrderPart::factory()->create();
        $this->putJson("/api/orders/{$part->order_id}/parts/{$part->id}", ['name' => 'Changed', 'purchase_price' => 1, 'customer_price' => -1])->assertUnprocessable();
        $this->assertDatabaseHas('order_parts', ['id' => $part->id, 'name' => 'Front brake pads', 'purchase_price' => 62, 'customer_price' => 85]);
    }

    public function test_zero_prices_and_maximum_prices_have_exact_margins(): void
    {
        $order = OrderFactory::new()->create();
        $this->postJson("/api/orders/{$order->id}/parts", ['name' => 'Free', 'purchase_price' => 0, 'customer_price' => 0])->assertCreated()->assertJsonPath('margin', '0.00');
        $this->postJson("/api/orders/{$order->id}/parts", ['name' => 'Boundary', 'purchase_price' => '999999.99', 'customer_price' => '0.01'])->assertCreated()->assertJsonPath('margin', '-999999.98');
    }

    public function test_missing_order_and_missing_part_return_404(): void
    {
        $order = OrderFactory::new()->create();
        $this->getJson('/api/orders/99999/parts')->assertNotFound();
        $this->postJson('/api/orders/99999/parts', [])->assertNotFound();
        $this->deleteJson("/api/orders/{$order->id}/parts/99999")->assertNotFound();
    }
}
