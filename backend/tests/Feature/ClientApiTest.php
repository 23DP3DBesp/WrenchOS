<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Database\Factories\OrderFactory;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ClientApiTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role' => 'Mechanic']));
    }

    public function test_creates_client_with_contact_details(): void
    {
        $payload = ['name' => 'Jānis Bērziņš', 'phone' => '+371 21234567', 'email' => 'janis@example.test'];

        $response = $this->postJson('/api/clients', $payload);

        $response->assertCreated()->assertJsonFragment($payload);
        $this->assertDatabaseHas('clients', $payload);
        $this->assertDatabaseCount('clients', 1);
    }

    public function test_creates_client_with_only_a_name_and_ignores_extra_fields(): void
    {
        $response = $this->postJson('/api/clients', ['name' => '  Marta Ozola  ', 'id' => 9988, 'role' => 'admin']);

        $response->assertCreated()->assertJsonPath('name', 'Marta Ozola')
            ->assertJsonPath('phone', null)->assertJsonPath('email', null)->assertJsonMissingPath('role');
        $this->assertDatabaseHas('clients', ['name' => 'Marta Ozola', 'phone' => null, 'email' => null]);
        $this->assertDatabaseMissing('clients', ['id' => 9988]);
    }

    public function test_returns_paginated_clients_in_stable_name_order(): void
    {
        Client::factory()->count(21)->sequence(fn ($sequence) => ['name' => sprintf('Client %02d', $sequence->index)])->create();

        $response = $this->getJson('/api/clients?page=2');

        $response->assertOk()->assertJsonPath('total', 21)->assertJsonPath('current_page', 2)
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Client 20');
    }

    #[TestWith(['Denis'])]
    #[TestWith(['21234567'])]
    #[TestWith(['DENIS@EXAMPLE.TEST'])]
    public function test_searches_by_name_phone_and_email(string $query): void
    {
        $client = Client::factory()->create(['name' => 'Denis Bespalov', 'phone' => '+371 21234567', 'email' => 'denis@example.test']);
        Client::factory()->create(['name' => 'Marta Ozola', 'phone' => '+371 29999999', 'email' => 'marta@example.test']);

        $response = $this->getJson('/api/clients?'.http_build_query(['q' => $query]));

        $response->assertOk()->assertJsonPath('total', 1)->assertJsonPath('data.0.id', $client->id);
    }

    #[TestWith(['%'])]
    #[TestWith(['_'])]
    #[TestWith(["' OR 1=1 --"])]
    public function test_search_treats_special_characters_as_text(string $query): void
    {
        $client = Client::factory()->create(['name' => 'Client '.$query]);
        Client::factory()->create(['name' => 'Unrelated client']);

        $response = $this->getJson('/api/clients?'.http_build_query(['q' => $query]));

        $response->assertOk()->assertJsonPath('total', 1)->assertJsonPath('data.0.id', $client->id);
    }

    public function test_returns_an_empty_result_for_an_unmatched_search(): void
    {
        Client::factory()->create(['name' => 'Denis', 'phone' => null, 'email' => null]);

        $response = $this->getJson('/api/clients?q=nomatch');

        $response->assertOk()->assertJsonPath('total', 0)->assertJsonCount(0, 'data');
    }

    public function test_shows_one_client(): void
    {
        $client = Client::factory()->create();
        Client::factory()->create();

        $response = $this->getJson("/api/clients/{$client->id}");

        $response->assertOk()->assertJsonPath('id', $client->id)->assertJsonPath('email', $client->email);
    }

    public function test_updates_contact_details_and_clears_optional_fields(): void
    {
        $client = Client::factory()->create();

        $response = $this->putJson("/api/clients/{$client->id}", ['name' => 'Updated Client', 'phone' => null, 'email' => '']);

        $response->assertOk()->assertJsonPath('name', 'Updated Client')->assertJsonPath('phone', null)->assertJsonPath('email', null);
        $this->assertDatabaseHas('clients', ['id' => $client->id, 'name' => 'Updated Client', 'phone' => null, 'email' => null]);
    }

    #[TestWith(['name', '', 'The name field is required.'])]
    #[TestWith(['email', 'not-an-email', 'The email field must be a valid email address.'])]
    #[TestWith(['phone', ['invalid'], 'The phone field must be a string.'])]
    public function test_returns_422_without_creating_invalid_clients(string $field, mixed $value, string $message): void
    {
        $response = $this->postJson('/api/clients', ['name' => 'Client', $field => $value]);

        $response->assertUnprocessable()->assertJsonValidationErrors([$field => $message]);
        $this->assertDatabaseCount('clients', 0);
    }

    #[TestWith(['name', 256])]
    #[TestWith(['phone', 41])]
    #[TestWith(['email', 256])]
    public function test_returns_422_for_fields_over_the_length_limit(string $field, int $length): void
    {
        $response = $this->postJson('/api/clients', ['name' => 'Client', $field => str_repeat('a', $length)]);

        $response->assertUnprocessable()->assertJsonValidationErrors([$field]);
        $this->assertDatabaseCount('clients', 0);
    }

    public function test_invalid_update_preserves_existing_client(): void
    {
        $client = Client::factory()->create();

        $response = $this->putJson("/api/clients/{$client->id}", ['name' => 'Changed', 'email' => 'invalid']);

        $response->assertUnprocessable()->assertJsonValidationErrors(['email']);
        $this->assertDatabaseHas('clients', ['id' => $client->id, 'name' => $client->name, 'email' => $client->email]);
    }

    public function test_deleting_client_does_not_delete_legacy_orders_or_other_clients(): void
    {
        $client = Client::factory()->create();
        $other = Client::factory()->create();
        $order = OrderFactory::new()->create(['customer' => $client->name]);

        $response = $this->deleteJson("/api/clients/{$client->id}");

        $response->assertNoContent();
        $this->assertModelMissing($client);
        $this->assertModelExists($other);
        $this->assertModelExists($order);
    }

    #[TestWith(['GET'])]
    #[TestWith(['PUT'])]
    #[TestWith(['DELETE'])]
    public function test_returns_404_for_missing_client(string $method): void
    {
        $this->json($method, '/api/clients/999999')->assertNotFound();
        $this->assertDatabaseCount('clients', 0);
    }

    #[TestWith(['page' => -1])]
    #[TestWith(['q' => ['invalid']])]
    public function test_returns_422_for_invalid_search_parameters(mixed $page = null, mixed $q = null): void
    {
        $response = $this->getJson('/api/clients?'.http_build_query(array_filter(['page' => $page, 'q' => $q], fn ($value) => $value !== null)));

        $response->assertUnprocessable();
    }
}
