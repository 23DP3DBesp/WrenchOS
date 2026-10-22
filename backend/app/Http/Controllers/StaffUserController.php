<?php

namespace App\Http\Controllers;

use App\Models\AdminAuditEvent;
use App\Models\Service;
use App\Models\ServiceMembership;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class StaffUserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'q' => ['nullable', 'string', 'max:255'],
            'role' => ['nullable', Rule::in(User::ROLES)],
            'active' => ['nullable', 'boolean'],
        ]);
        $serviceId = (int) $request->attributes->get('service_id');
        $query = User::query()->whereNull('system_role')->where(function (Builder $users) use ($serviceId): void {
            $users->whereHas('serviceMemberships', fn (Builder $memberships) => $memberships->where('service_id', $serviceId)->where('status', '!=', 'revoked'))
                ->orWhereHas('client', fn (Builder $clients) => $clients->where('service_id', $serviceId));

            if (Service::query()->count() === 1) {
                $users->orWhere(fn (Builder $unlinked) => $unlinked->where('role', 'User')->whereNull('client_id')->whereNull('system_role'));
            }
        })->with('client:id,name')->select(['id', 'name', 'email', 'role', 'client_id', 'is_active', 'created_at'])->orderBy('name');
        if (isset($filters['user_id'])) {
            $query->whereKey($filters['user_id']);
        }
        if (! empty($filters['role'])) {
            if ($filters['role'] === 'User') {
                $query->where(fn (Builder $users) => $users->whereHas('client', fn (Builder $clients) => $clients->where('service_id', $serviceId))
                    ->orWhere(fn (Builder $unlinked) => Service::query()->count() === 1 ? $unlinked->where('role', 'User')->whereNull('client_id')->whereNull('system_role') : $unlinked->whereRaw('1 = 0')));
            } else {
                $membershipRole = $filters['role'] === 'Admin' ? 'service_admin' : 'employee';
                $query->whereHas('serviceMemberships', fn (Builder $memberships) => $memberships->where('service_id', $serviceId)->where('role', $membershipRole)->where('status', '!=', 'revoked'));
            }
        }
        if (isset($filters['active'])) {
            $membershipStatus = $filters['active'] ? 'active' : 'suspended';
            $query->where(fn (Builder $users) => $users->whereHas('serviceMemberships', fn (Builder $memberships) => $memberships->where('service_id', $serviceId)->where('status', $membershipStatus))
                ->orWhere(fn (Builder $clients) => $clients->where('is_active', $filters['active'])->whereHas('client', fn (Builder $client) => $client->where('service_id', $serviceId))));
        }
        $term = trim($filters['q'] ?? '');
        if ($term !== '') {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($term)).'%';
            $query->where(fn (Builder $users) => $users->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("LOWER(email) LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereHas('client', fn (Builder $clients) => $clients->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern])));
        }

        $results = $query->paginate(20)->withQueryString();
        $results->getCollection()->transform(fn (User $user) => $this->withServiceRole($user, $serviceId));

        return response()->json($results);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $serviceId = (int) $request->attributes->get('service_id');
        abort_if($user->system_role !== null, 403);
        abort_unless($this->belongsToService($user, $serviceId), 404);
        $currentRole = $this->serviceRole($user, $serviceId);
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'role' => ['sometimes', Rule::in(User::ROLES)],
            'client_id' => ['sometimes', 'nullable', 'integer', Rule::exists('clients', 'id')->where('service_id', $serviceId), Rule::unique('users', 'client_id')->ignore($user)],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        abort_if($data === [], 422, 'Choose an account field to change.');
        $suspending = array_key_exists('is_active', $data) && ! filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN);
        abort_if($user->is(auth()->user()) && (($data['role'] ?? $currentRole) !== 'Admin' || $suspending), 409, 'You cannot remove your own administrator access.');
        $role = $data['role'] ?? $currentRole;
        if ($role !== 'User') {
            $data['client_id'] = null;
        } elseif ($role === 'User' && $user->role !== 'User' && empty($data['client_id'])) {
            throw ValidationException::withMessages(['client_id' => 'Choose a client record for this account.']);
        }
        $before = $this->withServiceRole($user, $serviceId)->only(['name', 'email', 'role', 'client_id', 'is_active']);
        try {
            DB::transaction(function () use ($request, $user, $data, $role, $before, $suspending, $serviceId): void {
                $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
                $membership = ServiceMembership::query()->where('service_id', $serviceId)->where('user_id', $lockedUser->id)->lockForUpdate()->first();
                $hasOtherMemberships = ServiceMembership::query()->where('user_id', $lockedUser->id)->where('service_id', '!=', $serviceId)->where('status', '!=', 'revoked')->exists();
                abort_if($hasOtherMemberships && $role === 'User', 409, 'Linking this account as a client requires a separate client membership.');
                abort_if($hasOtherMemberships && (array_key_exists('name', $data) || array_key_exists('email', $data)), 409, 'This account profile is shared with another service.');
                $removingAdmin = $membership?->role === 'service_admin' && $membership->status === 'active' &&
                    (($data['role'] ?? 'Admin') !== 'Admin' || $suspending);
                if ($removingAdmin) {
                    $activeAdmins = ServiceMembership::query()->where('service_id', $serviceId)
                        ->where('role', 'service_admin')->where('status', 'active')->lockForUpdate()->get(['id']);
                    if ($activeAdmins->count() <= 1) {
                        throw ValidationException::withMessages(['role' => 'The last administrator cannot be demoted or suspended.']);
                    }
                }

                if (! $hasOtherMemberships) {
                    $lockedUser->fill(collect($data)->only(['name', 'email'])->all());
                    $lockedUser->role = $role;
                    if (array_key_exists('client_id', $data) || $role !== 'User') {
                        $lockedUser->client_id = $role === 'User' ? $data['client_id'] : null;
                    }
                }
                if (array_key_exists('is_active', $data) && ! $hasOtherMemberships) {
                    $lockedUser->is_active = $data['is_active'];
                }
                $lockedUser->save();

                if ($role === 'User') {
                    ServiceMembership::query()->where('service_id', $serviceId)->where('user_id', $lockedUser->id)->update(['status' => 'revoked']);
                } else {
                    ServiceMembership::query()->updateOrCreate(
                        ['service_id' => $serviceId, 'user_id' => $lockedUser->id],
                        ['role' => $role === 'Admin' ? 'service_admin' : 'employee', 'status' => $suspending ? 'suspended' : 'active', 'joined_at' => $membership?->joined_at ?? now()],
                    );
                }

                $after = $this->withServiceRole($lockedUser->fresh(), $serviceId)->only(['name', 'email', 'role', 'client_id', 'is_active']);
                $changes = array_filter($after, fn ($value, $key) => $before[$key] !== $value, ARRAY_FILTER_USE_BOTH);
                AdminAuditEvent::query()->create(['actor_id' => $request->user()->id, 'target_user_id' => $lockedUser->id, 'action' => 'account.updated', 'details' => ['changes' => $changes]]);
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['client_id' => 'This client already has an account.']);
        }

        return response()->json($this->withServiceRole($user->fresh()->load('client:id,name'), $serviceId)->only(['id', 'name', 'email', 'role', 'client_id', 'is_active', 'client']));
    }

    public function resetPassword(Request $request, User $user): JsonResponse
    {
        $serviceId = (int) $request->attributes->get('service_id');
        abort_if($user->system_role !== null, 403);
        abort_unless($this->belongsToService($user, $serviceId), 404);
        abort_if(ServiceMembership::query()->where('user_id', $user->id)->where('service_id', '!=', $serviceId)->where('status', '!=', 'revoked')->exists(), 409, 'This account is shared with another service and its password is managed globally.');
        abort_if(! $user->is_active, 409, 'Reactivate the account before resetting its password.');
        abort_if($user->is($request->user()), 409, 'Use the regular password reset flow for your own account.');
        $temporaryPassword = Str::random(18).'A1';
        $user->forceFill(['password' => $temporaryPassword])->save();
        AdminAuditEvent::query()->create(['actor_id' => $request->user()->id, 'target_user_id' => $user->id, 'action' => 'account.password_reset']);

        return response()->json(['temporary_password' => $temporaryPassword]);
    }

    public function audit(Request $request): JsonResponse
    {
        $request->validate(['page' => ['nullable', 'integer', 'min:1']]);

        return response()->json(AdminAuditEvent::query()->with(['actor:id,name,email', 'target:id,name,email'])->latest('id')->paginate(30));
    }

    public function store(Request $request): JsonResponse
    {
        $request->merge(['email' => strtolower((string) $request->input('email'))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'], 'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'max:255', Password::min(12)->letters()->numbers()],
            'role' => ['required', Rule::in(User::ROLES)],
            'client_id' => [Rule::requiredIf($request->input('role') === 'User'), 'nullable', 'integer', Rule::exists('clients', 'id')->where('service_id', (int) $request->attributes->get('service_id')), 'unique:users,client_id'],
        ]);
        $serviceId = (int) $request->attributes->get('service_id');
        $user = DB::transaction(function () use ($data, $request, $serviceId): User {
            $user = new User;
            $user->fill(collect($data)->only(['name', 'email', 'password'])->all());
            $user->role = $data['role'];
            $user->client_id = $data['role'] === 'User' ? $data['client_id'] : null;
            $user->save();
            if ($data['role'] !== 'User') {
                ServiceMembership::query()->create([
                    'service_id' => $serviceId,
                    'user_id' => $user->id,
                    'role' => $data['role'] === 'Admin' ? 'service_admin' : 'employee',
                    'status' => 'active',
                    'joined_at' => now(),
                ]);
            }
            AdminAuditEvent::query()->create(['actor_id' => $request->user()->id, 'target_user_id' => $user->id, 'action' => 'account.created', 'details' => ['role' => $user->role]]);

            return $user;
        });
        $user->sendEmailVerificationNotification();

        return response()->json($user->only(['id', 'name', 'email', 'role', 'client_id', 'is_active']), 201);
    }

    private function belongsToService(User $user, int $serviceId): bool
    {
        return $user->serviceMemberships()->where('service_id', $serviceId)->where('status', '!=', 'revoked')->exists()
            || $user->client()->where('service_id', $serviceId)->exists()
            || ($user->system_role === null && Service::query()->count() === 1 && $user->role === 'User' && $user->client_id === null);
    }

    private function serviceRole(User $user, int $serviceId): ?string
    {
        $membershipRole = $user->serviceMemberships()->where('service_id', $serviceId)->where('status', '!=', 'revoked')->value('role');

        if ($membershipRole !== null) {
            return match ($membershipRole) {
                'service_admin' => 'Admin',
                'employee' => 'Mechanic',
                default => null,
            };
        }

        if ($user->client()->where('service_id', $serviceId)->exists() || ($user->system_role === null && Service::query()->count() === 1 && $user->role === 'User')) {
            return 'User';
        }

        return null;
    }

    private function withServiceRole(User $user, int $serviceId): User
    {
        $role = $this->serviceRole($user, $serviceId);
        $membershipStatus = $user->serviceMemberships()->where('service_id', $serviceId)->where('status', '!=', 'revoked')->value('status');

        $user->setAttribute('role', $role ?? $user->role);
        $user->setAttribute('is_active', $membershipStatus === null ? $user->is_active : $membershipStatus === 'active');

        return $user;
    }
}
