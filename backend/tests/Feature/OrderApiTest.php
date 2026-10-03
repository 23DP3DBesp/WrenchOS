<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Factories\OrderFactory;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class OrderApiTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role' => 'Mechanic']));
    }

    public function test_creates_a_waiting_order_without_a_completion_date(): void
    {
        $this->travelTo('2026-09-23 09:48:00');
        $payload = [
            'car' => 'Mercedes-Benz E280',
            'plate' => 'AB-1234',
            'customer' => 'Denis Bespalov',
            'description' => 'Noise when braking',
            'price' => 241.50,
        ];

        $response = $this->postJson('/api/orders', $payload);

        $response->assertCreated()->assertJsonFragment($payload)
            ->assertJsonPath('status', 'Waiting')
            ->assertJsonPath('created_at', '2026-09-23T09:48:00.000000Z');
        $this->assertDatabaseHas('orders', [...$payload, 'status' => 'Waiting']);
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_lists_orders_with_the_newest_first(): void
    {
        $older = OrderFactory::new()->create(['created_at' => '2026-09-01 09:00:00']);
        $newer = OrderFactory::new()->create(['created_at' => '2026-09-02 09:00:00']);

        $response = $this->getJson('/api/orders');

        $response->assertOk()->assertJsonCount(2)
            ->assertJsonPath('0.id', $newer->id)
            ->assertJsonPath('1.id', $older->id);
    }

    #[TestWith(['Waiting'])]
    #[TestWith(['In Progress'])]
    #[TestWith(['Waiting for Parts'])]
    #[TestWith(['Ready'])]
    #[TestWith(['Completed'])]
    #[TestWith(['Cancelled'])]
    public function test_saves_each_supported_status_and_order_changes(string $status): void
    {
        $order = OrderFactory::new()->create();
        $payload = [
            'car' => 'BMW 530d', 'plate' => 'KL-7777', 'customer' => 'Marta Ozola',
            'description' => 'Diagnostics', 'price' => 85.75, 'status' => $status,
        ];

        $response = $this->putJson("/api/orders/{$order->id}", $payload);

        $response->assertOk()->assertJsonFragment($payload);
        $this->assertDatabaseHas('orders', ['id' => $order->id, ...$payload]);
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_returns_422_for_missing_required_fields_without_creating_an_order(): void
    {
        $response = $this->postJson('/api/orders', []);

        $response->assertUnprocessable()->assertJsonValidationErrors([
            'car' => 'The car field is required.',
            'plate' => 'The plate field is required.',
            'customer' => 'The customer field is required.',
            'price' => 'The price field is required.',
        ]);
        $this->assertDatabaseCount('orders', 0);
    }

    #[TestWith(['price', -1, 'The price field must be at least 0.'])]
    #[TestWith(['status', 'Overdue', 'The selected status is invalid.'])]
    public function test_returns_422_without_changing_an_order_for_invalid_input(
        string $field, mixed $value, string $message
    ): void {
        $order = OrderFactory::new()->create();
        $original = $order->only(['car', 'plate', 'customer', 'description', 'price', 'status']);

        $response = $this->putJson("/api/orders/{$order->id}", [...$original, $field => $value]);

        $response->assertUnprocessable()->assertJsonValidationErrors([$field => $message]);
        $this->assertDatabaseHas('orders', ['id' => $order->id, ...$original]);
    }

    public function test_deletes_only_the_selected_order(): void
    {
        $order = OrderFactory::new()->create();
        $other = OrderFactory::new()->create();

        $response = $this->deleteJson("/api/orders/{$order->id}");

        $response->assertNoContent();
        $this->assertModelMissing($order);
        $this->assertModelExists($other);
        $this->assertDatabaseCount('orders', 1);
    }

    #[TestWith(['PUT'])]
    #[TestWith(['DELETE'])]
    public function test_returns_404_for_an_order_that_does_not_exist(string $method): void
    {
        $response = $this->json($method, '/api/orders/999999');

        $response->assertNotFound();
        $this->assertDatabaseCount('orders', 0);
    }
}
