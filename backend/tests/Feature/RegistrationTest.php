<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Service;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use RuntimeException;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function payload(): array
    {
        return ['name' => 'New client', 'email' => 'NEW@example.test', 'password' => 'StrongPassword123', 'password_confirmation' => 'StrongPassword123'];
    }

    public function test_registration_creates_client_session_without_privilege_escalation(): void
    {
        Notification::fake();
        $existing = Client::factory()->create(['email' => 'new@example.test']);
        $response = $this->postJson('/api/auth/register', [...$this->payload(), 'role' => 'Admin', 'client_id' => $existing->id])
            ->assertCreated()
            ->assertJsonPath('role', 'User')
            ->assertJsonPath('email', 'new@example.test')
            ->assertJsonPath('email_verification_required', true)
            ->assertJsonPath('verification_email_sent', true)
            ->assertJsonMissingPath('password')
            ->assertJsonMissingPath('mfa_setup_required');
        $user = User::findOrFail($response->json('id'));
        $this->assertNotSame($existing->id, $user->client_id);
        $this->assertTrue(Hash::check('StrongPassword123', $user->password));
        $this->assertAuthenticatedAs($user, 'web');
        $this->assertFalse($user->hasVerifiedEmail());
        Notification::assertSentTo($user, VerifyEmail::class, function (VerifyEmail $notification) use ($user): bool {
            $message = $notification->toMail($user);
            $this->assertInstanceOf(MailMessage::class, $message);
            $this->assertStringStartsWith(config('app.url').'/email/verify/'.$user->id.'/', $message->actionUrl);

            return true;
        });
        $this->getJson('/api/portal')->assertForbidden();
        $verificationUrl = URL::temporarySignedRoute('verification.verify', now()->addMinutes(30), [
            'id' => $user->id,
            'hash' => sha1($user->getEmailForVerification()),
        ]);
        $this->get($verificationUrl)->assertRedirect(rtrim((string) env('FRONTEND_URL', config('app.url')), '/').'/email-verified');
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->actingAs($user->fresh());
        $this->getJson('/api/portal')->assertOk()->assertExactJson([]);
        $this->getJson('/api/orders')->assertForbidden();
        $this->assertDatabaseHas('clients', ['id' => $user->client_id, 'email' => 'new@example.test', 'name' => 'New client']);
    }

    public function test_confirmation_and_password_validation_prevent_partial_records(): void
    {
        $this->postJson('/api/auth/register', [...$this->payload(), 'password_confirmation' => 'Different123'])->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->postJson('/api/auth/register', [...$this->payload(), 'password' => 'short', 'password_confirmation' => 'short'])->assertUnprocessable();
        $this->postJson('/api/auth/register', [...$this->payload(), 'name' => '', 'email' => 'invalid'])->assertUnprocessable()->assertJsonValidationErrors(['name', 'email']);
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('clients', 0);
        $this->assertGuest();
    }

    public function test_registration_accepts_a_six_character_password_with_letters_and_numbers(): void
    {
        Notification::fake();
        $this->postJson('/api/auth/register', [
            'name' => 'Short Password Client',
            'email' => 'short-password@example.test',
            'password' => 'Abc123',
            'password_confirmation' => 'Abc123',
        ])->assertCreated();

        $this->assertDatabaseHas('users', ['email' => 'short-password@example.test']);
    }

    public function test_driver_can_register_before_any_service_exists(): void
    {
        Notification::fake();
        Service::query()->firstOrFail()->delete();

        $response = $this->postJson('/api/auth/register', $this->payload())->assertCreated();

        $this->assertDatabaseHas('clients', [
            'id' => $response->json('client_id'),
            'email' => 'new@example.test',
            'service_id' => null,
        ]);
    }

    public function test_driver_can_register_without_choosing_between_services(): void
    {
        Notification::fake();
        Service::factory()->create();

        $response = $this->postJson('/api/auth/register', $this->payload())->assertCreated();

        $this->assertDatabaseHas('clients', [
            'id' => $response->json('client_id'),
            'email' => 'new@example.test',
            'service_id' => null,
        ]);
    }

    public function test_registration_succeeds_when_verification_mail_delivery_fails(): void
    {
        Notification::shouldReceive('send')->once()->andThrow(new RuntimeException('SMTP unavailable'));

        $response = $this->postJson('/api/auth/register', $this->payload())
            ->assertCreated()
            ->assertJsonPath('verification_email_sent', false);

        $this->assertDatabaseHas('users', ['email' => 'new@example.test']);
        $this->assertAuthenticatedAs(User::findOrFail($response->json('id')), 'web');
    }

    public function test_duplicate_email_does_not_create_client(): void
    {
        User::factory()->create(['email' => 'new@example.test']);
        $this->postJson('/api/auth/register', $this->payload())->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->assertDatabaseCount('clients', 0);
        $this->assertGuest();
    }

    public function test_registration_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/auth/register', [])->assertUnprocessable();
        }
        $this->postJson('/api/auth/register', [])->assertStatus(429);
    }

    public function test_signed_in_user_cannot_create_another_account_through_registration(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'Mechanic']));
        $this->postJson('/api/auth/register', $this->payload())->assertStatus(409);
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('clients', 0);
    }
}
