<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\OrderAttachment;
use App\Models\User;
use App\Models\Vehicle;
use Database\Factories\OrderFactory;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OrderAttachmentTest extends TestCase
{
    use LazilyRefreshDatabase;

    private array $sourceFiles = [];

    private function realFile(string $name, string $content): UploadedFile
    {
        $source = UploadedFile::fake()->createWithContent($name, $content);
        $this->sourceFiles[] = $source;

        return new UploadedFile($source->getPathname(), $name, null, null, true);
    }

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function photo(): UploadedFile
    {
        return $this->realFile('photo.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aPioAAAAASUVORK5CYII='));
    }

    public function test_upload_lists_real_metadata_and_removes_private_file(): void
    {
        $staff = User::factory()->create(['role' => 'Mechanic']);
        $this->actingAs($staff);
        $order = OrderFactory::new()->create();
        $url = '/api/orders/'.$order->id.'/attachments';
        $response = $this->postJson($url, ['file' => $this->photo(), 'shared_with_client' => false, 'author_name' => 'Spoof', 'user_id' => 999])->assertCreated()->assertJsonPath('author_name', $staff->name)->assertJsonPath('shared_with_client', false)->assertJsonPath('mime_type', 'image/png')->assertJsonMissingPath('path');
        $attachment = OrderAttachment::findOrFail($response->json('id'));
        Storage::disk('local')->assertExists($attachment->path);
        $this->getJson($url)->assertOk()->assertJsonCount(1, 'data')->assertJsonStructure(['max_upload_bytes'])->assertJsonMissingPath('data.0.path');
        $this->get($url.'/'.$attachment->id.'/file')->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->deleteJson($url.'/'.$attachment->id)->assertNoContent();
        Storage::disk('local')->assertMissing($attachment->path);
    }

    public function test_rejects_unsafe_and_oversize_uploads_without_saving(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'Admin']));
        $order = OrderFactory::new()->create();
        foreach ([$this->realFile('image.png', '<script>alert(1)</script>'), UploadedFile::fake()->create('large.mp4', 25601, 'video/mp4'), $this->realFile('image.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>')] as $file) {
            $this->postJson('/api/orders/'.$order->id.'/attachments', ['file' => $file, 'shared_with_client' => false])->assertUnprocessable()->assertJsonValidationErrors('file');
        }
        $this->assertDatabaseCount('order_attachments', 0);
        $this->assertCount(0, Storage::disk('local')->allFiles());
    }

    public function test_ownership_sharing_and_nested_binding_are_enforced(): void
    {
        $client = Client::factory()->create();
        $vehicle = Vehicle::factory()->create(['client_id' => $client->id]);
        $order = OrderFactory::new()->create(['client_id' => $client->id, 'vehicle_id' => $vehicle->id]);
        $staff = User::factory()->create(['role' => 'Mechanic']);
        $attachment = OrderAttachment::factory()->create(['order_id' => $order->id, 'user_id' => $staff->id]);
        Storage::disk('local')->put($attachment->path, 'photo');
        $url = '/api/orders/'.$order->id.'/attachments/'.$attachment->id;
        $this->getJson($url.'/file')->assertUnauthorized();
        $customer = User::factory()->create(['role' => 'User', 'client_id' => $client->id]);
        $this->actingAs($customer);
        $this->getJson($url.'/file')->assertForbidden();
        $this->getJson('/api/portal')->assertJsonCount(0, '0.orders.0.attachments');
        $this->patchJson($url, ['shared_with_client' => true])->assertForbidden();
        $this->deleteJson($url)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'Mechanic']));
        $this->patchJson($url, ['shared_with_client' => true])->assertForbidden();
        $this->deleteJson($url)->assertForbidden();
        $this->actingAs($staff);
        $this->patchJson($url, ['shared_with_client' => true])->assertOk();
        $other = OrderFactory::new()->create();
        $this->getJson('/api/orders/'.$other->id.'/attachments/'.$attachment->id.'/file')->assertNotFound();
        $this->actingAs($customer);
        $this->get($url.'/file')->assertOk();
        $this->getJson('/api/portal')->assertJsonCount(1, '0.orders.0.attachments')->assertJsonMissingPath('0.orders.0.attachments.0.path');
        $this->getJson('/api/orders/'.$order->id.'/attachments')->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'User', 'client_id' => Client::factory()->create()->id]));
        $this->getJson($url.'/file')->assertForbidden();
        $this->actingAs($customer);
        $vehicle->update(['client_id' => Client::factory()->create()->id]);
        $this->getJson($url.'/file')->assertForbidden();
    }

    public function test_order_deletion_removes_files_and_attachment_rows(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'Admin']));
        $attachment = OrderAttachment::factory()->create();
        Storage::disk('local')->put($attachment->path, 'photo');
        $this->deleteJson('/api/orders/'.$attachment->order_id)->assertNoContent();
        Storage::disk('local')->assertMissing($attachment->path);
        $this->assertDatabaseCount('order_attachments', 0);
    }

    public function test_video_upload_is_supported_and_list_is_paginated(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'Mechanic']));
        $order = OrderFactory::new()->create();
        $url = '/api/orders/'.$order->id.'/attachments';
        $this->postJson($url, ['file' => UploadedFile::fake()->create('clip.mp4', 100, 'video/mp4'), 'shared_with_client' => true])->assertCreated()->assertJsonPath('mime_type', 'video/mp4');
        OrderAttachment::factory()->count(12)->create(['order_id' => $order->id]);
        $this->getJson($url)->assertJsonCount(12, 'data');
        $this->getJson($url.'?page=2')->assertJsonCount(1, 'data');
    }
}
