<?php

namespace Tests\Feature;

use App\Models\OrderPart;
use App\Models\User;
use Database\Factories\OrderFactory;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class OrderPricingTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role' => 'Mechanic']));
    }

    public function test_new_orders_without_a_manual_price_use_automatic_totals(): void
    {
        $data = ['car' => 'BMW', 'plate' => 'AA-1234', 'customer' => 'Test', 'description' => 'Inspection'];
        $response = $this->postJson('/api/orders', $data)->assertCreated()->assertJsonPath('pricing_mode', 'automatic');
        $id = $response->json('id');
        $this->assertDatabaseHas('orders', ['id' => $id, 'price' => 0]);
        $this->putJson('/api/orders/'.$id, [...$data, 'status' => 'Waiting', 'price' => 999, 'pricing_mode' => 'manual'])->assertOk();
        $this->assertDatabaseHas('orders', ['id' => $id, 'price' => 0, 'pricing_mode' => 'automatic']);
    }

    public function test_item_mutations_recalculate_exact_customer_totals(): void
    {
        $order = OrderFactory::new()->create(['pricing_mode' => 'automatic', 'price' => 0]);
        $url = '/api/orders/'.$order->id;
        $part = $this->postJson($url.'/parts', ['name' => 'Part', 'purchase_price' => '0.30', 'customer_price' => '0.10'])->assertCreated()->json('id');
        $work = $this->postJson($url.'/labours', ['name' => 'Work', 'customer_price' => '0.20'])->assertCreated()->json('id');
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'price' => 0.30]);
        $this->getJson($url)->assertJsonPath('pricing.total', '0.30')->assertJsonPath('pricing.parts_margin', '-0.20')->assertJsonPath('pricing.purchase', '0.30');
        $this->putJson($url.'/parts/'.$part, ['name' => 'Part', 'purchase_price' => '0.30', 'customer_price' => '10.25'])->assertOk();
        $this->putJson($url.'/labours/'.$work, ['name' => 'Work', 'customer_price' => '2.35'])->assertOk();
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'price' => 12.60]);
        $this->deleteJson($url.'/parts/'.$part)->assertNoContent();
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'price' => 2.35]);
        $this->deleteJson($url.'/labours/'.$work)->assertNoContent();
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'price' => 0]);
    }

    public function test_legacy_total_is_preserved_until_explicit_conversion(): void
    {
        $order = OrderFactory::new()->create(['price' => 150]);
        $url = '/api/orders/'.$order->id;
        $this->postJson($url.'/labours', ['name' => 'Inspection', 'customer_price' => '40.50'])->assertCreated();
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'price' => 150, 'pricing_mode' => 'manual']);
        $this->postJson($url.'/automatic-pricing')->assertOk()->assertJsonPath('pricing.total', '40.50')->assertJsonPath('pricing_mode', 'automatic');
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'price' => 40.50]);
    }

    public function test_client_cannot_change_pricing_mode(): void
    {
        $order = OrderFactory::new()->create(['price' => 150]);
        $this->actingAs(User::factory()->create(['role' => 'User']));
        $this->postJson('/api/orders/'.$order->id.'/automatic-pricing')->assertForbidden();
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'price' => 150, 'pricing_mode' => 'manual']);
    }

    public function test_overflow_rolls_back_the_position_and_total(): void
    {
        $order = OrderFactory::new()->create(['pricing_mode' => 'automatic', 'price' => '99999999.00']);
        OrderPart::factory()->count(100)->create(['order_id' => $order->id, 'customer_price' => '999999.99']);
        $this->postJson('/api/orders/'.$order->id.'/labours', ['name' => 'Too much', 'customer_price' => '1.00'])->assertUnprocessable();
        $this->assertDatabaseCount('order_labours', 0);
        $this->assertDatabaseHas('orders',['id' => $order->id, 'price' => 99999999]);
    }
}
