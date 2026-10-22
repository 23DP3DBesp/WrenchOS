<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        abort_if($request->user() !== null, 409, 'Sign out before creating an account.');
        if (is_string($request->input('email'))) {
            $request->merge(['email' => strtolower($request->input('email'))]);
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'max:255', 'confirmed', Password::min(6)->letters()->numbers()],
        ]);
        $user = DB::transaction(function () use ($data): User {
            $client = Client::create(['name' => $data['name'], 'email' => $data['email']]);
            $user = new User($data);
            $user->role = 'User';
            $user->client_id = $client->id;
            $user->save();

            return $user;
        });
        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $verificationEmailSent = true;
        try {
            $user->sendEmailVerificationNotification();
        } catch (\Throwable $exception) {
            report($exception);
            $verificationEmailSent = false;
        }

        $response = $this->me($request);
        $response->setData([...$response->getData(true), 'verification_email_sent' => $verificationEmailSent]);

        return $response->setStatusCode(201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255'], 'password' => ['required', 'string', 'max:255']]);
        $key = 'login:'.hash('sha256', strtolower($data['email']).'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return response()->json(['message' => 'Too many login attempts. Try again in a minute.'], 429);
        }
        if (! Auth::guard('web')->attempt(['email' => strtolower($data['email']), 'password' => $data['password']])) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => 'The email or password is incorrect.']);
        }
        if (! Auth::user()->is_active) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            throw ValidationException::withMessages(['email' => 'The email or password is incorrect.']);
        }
        RateLimiter::clear($key);
        $request->session()->regenerate();

        return $this->me($request);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->is_active, 401);
        $memberships = $user->serviceMemberships()->where('status', 'active')->whereHas('service', fn ($services) => $services
            ->where('approval_status', 'approved')->where('operational_status', 'active'))->limit(2)->get(['role']);
        $role = $user->isPlatformCreator() ? 'Admin' : ($memberships->count() === 1 ? match ($memberships->first()->role) {
            'service_admin' => 'Admin',
            'employee' => 'Mechanic',
            default => $user->role,
        } : $user->role);

        return response()->json([
            ...$user->only(['id', 'name', 'email', 'client_id', 'is_active', 'system_role', 'email_verified_at']),
            'role' => $role,
            'email_verification_required' => ! $user->hasVerifiedEmail(),
        ]);
    }

    public function logout(Request $request): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }

    public function sendPasswordResetLink(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        $email = strtolower($data['email']);

        // Always return the same result so this endpoint cannot be used to enumerate accounts.
        PasswordBroker::sendResetLink(['email' => $email]);

        return response()->json(['message' => 'If an account exists for this email, a reset link has been sent.']);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'token' => ['required', 'string'],
            'password' => ['required', 'string', 'confirmed', Password::min(6)->letters()->numbers()],
        ]);
        $data['email'] = strtolower($data['email']);

        $status = PasswordBroker::reset($data, function (User $user, string $password): void {
            DB::transaction(function () use ($user, $password): void {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                DB::table('sessions')->where('user_id', $user->id)->delete();
                DB::table('personal_access_tokens')->where('tokenable_type', $user->getMorphClass())->where('tokenable_id', $user->id)->delete();
            });
        });

        if ($status !== PasswordBroker::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => [__($status)]]);
        }

        return response()->json(['message' => 'Password reset successfully.']);
    }
}
