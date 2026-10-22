<?php

namespace App\Http\Controllers;

use App\Models\ServiceMembership;
use App\Models\User;
use App\Support\PlatformAuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PlatformUserController extends Controller
{
    public function index(Request $request, PlatformAuditLogger $audit): JsonResponse
    {
        $filters = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'q' => ['nullable', 'string', 'max:255'],
            'active' => ['nullable', 'boolean'],
        ]);
        $query = User::query()->with(['serviceMemberships' => fn ($memberships) => $memberships->where('status', '!=', 'revoked')->with(['service' => fn ($service) => $service->withTrashed()])])->orderBy('name');
        if (array_key_exists('active', $filters)) {
            $query->where('is_active', filter_var($filters['active'], FILTER_VALIDATE_BOOLEAN));
        }
        if (! empty($filters['q'])) {
            $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($filters['q'])).'%';
            $query->where(fn (Builder $users) => $users->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$term])
                ->orWhereRaw("LOWER(email) LIKE ? ESCAPE '!'", [$term]));
        }
        $users = $query->paginate(25)->withQueryString();
        $users->getCollection()->transform(fn (User $user): array => [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'system_role' => $user->system_role,
            'client_id' => $user->client_id,
            'is_active' => $user->is_active,
            'email_verified_at' => $user->email_verified_at,
            'created_at' => $user->created_at,
            'memberships' => $user->serviceMemberships->map(fn (ServiceMembership $membership): array => [
                'id' => $membership->id,
                'service_id' => $membership->service_id,
                'service_name' => $membership->service?->name,
                'role' => $membership->role,
                'status' => $membership->status,
                'joined_at' => $membership->joined_at,
            ])->all(),
        ]);
        $audit->record($request, 'user.listed', details: ['page' => $users->currentPage()]);

        return response()->json($users);
    }

    public function update(Request $request, int $userId, PlatformAuditLogger $audit): JsonResponse
    {
        $user = User::query()->findOrFail($userId);
        abort_if($user->system_role !== null, 403, 'System accounts cannot be managed here.');
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        abort_if($data === [], 422, 'Choose account information to change.');
        abort_if($user->is($request->user()) && isset($data['is_active']) && ! $data['is_active'], 409, 'You cannot suspend your own platform account.');
        DB::transaction(function () use ($user, $data, $request, $audit): void {
            if (array_key_exists('is_active', $data) && ! $data['is_active']) {
                $serviceIds = DB::table('service_memberships')->where('user_id', $user->id)
                    ->where('role', 'service_admin')->where('status', 'active')->lockForUpdate()->pluck('service_id');
                foreach ($serviceIds as $serviceId) {
                    $activeAdmins = DB::table('service_memberships')->where('service_id', $serviceId)
                        ->where('role', 'service_admin')->where('status', 'active')->lockForUpdate()->count();
                    abort_if($activeAdmins <= 1, 409, 'Assign another active service administrator before suspending this account.');
                }
            }
            $before = $user->only(array_keys($data));
            $user->fill(collect($data)->only(['name', 'email'])->all());
            $suspendedMemberships = 0;
            if (array_key_exists('is_active', $data)) {
                $user->is_active = $data['is_active'];
            }
            $user->save();
            if (array_key_exists('is_active', $data) && ! $data['is_active']) {
                $suspendedMemberships = DB::table('service_memberships')->where('user_id', $user->id)
                    ->where('status', 'active')->update(['status' => 'suspended', 'updated_at' => now()]);
            }
            $changes = array_filter($user->only(array_keys($data)), fn ($value, $key) => $before[$key] !== $value, ARRAY_FILTER_USE_BOTH);
            $audit->record($request, 'user.updated', $user, ['changes' => $changes, 'memberships_suspended' => $suspendedMemberships]);
        });

        return response()->json($user->only(['id', 'name', 'email', 'role', 'system_role', 'client_id', 'is_active', 'created_at']));
    }

    public function updateMembership(Request $request, int $membershipId, PlatformAuditLogger $audit): JsonResponse
    {
        $membership = ServiceMembership::query()->with(['service', 'user'])->findOrFail($membershipId);
        abort_if($membership->user()->whereNotNull('system_role')->exists(), 403, 'System accounts cannot receive service membership changes.');
        abort_if($membership->service?->trashed(), 409, 'Restore the service before changing membership.');
        $data = $request->validate([
            'role' => ['sometimes', 'required', Rule::in(ServiceMembership::ROLES)],
            'status' => ['sometimes', 'required', Rule::in(ServiceMembership::STATUSES)],
        ]);
        abort_if($data === [], 422, 'Choose membership information to change.');
        abort_if(($data['status'] ?? $membership->status) === 'active' && ! $membership->user->is_active, 409, 'Reactivate the account before restoring service access.');
        DB::transaction(function () use ($membership, $data, $request, $audit): void {
            $membership = ServiceMembership::query()->whereKey($membership->id)->lockForUpdate()->firstOrFail();
            $before = $membership->only(array_keys($data));
            $isRemovingLastAdmin = $membership->role === 'service_admin' && $membership->status === 'active'
                && (($data['role'] ?? 'service_admin') !== 'service_admin' || ($data['status'] ?? 'active') !== 'active');
            if ($isRemovingLastAdmin) {
                $activeAdmins = ServiceMembership::query()->where('service_id', $membership->service_id)
                    ->where('role', 'service_admin')->where('status', 'active')->lockForUpdate()->count();
                abort_if($activeAdmins <= 1, 409, 'Assign another active service administrator before changing this membership.');
            }
            $membership->fill($data)->save();
            $audit->record($request, 'membership.updated', $membership, [
                'service_id' => $membership->service_id,
                'user_id' => $membership->user_id,
                'changes' => array_filter($membership->only(array_keys($data)), fn ($value, $key) => $before[$key] !== $value, ARRAY_FILTER_USE_BOTH),
            ]);
        });

        return response()->json($membership->fresh()->load('service:id,name')->only(['id', 'service_id', 'user_id', 'role', 'status', 'joined_at', 'service']));
    }

    public function resetPassword(Request $request, int $userId, PlatformAuditLogger $audit): JsonResponse
    {
        $user = User::query()->findOrFail($userId);
        abort_if($user->system_role !== null, 403, 'System account passwords must be rotated through a secure owner-managed recovery process.');
        abort_if($user->is($request->user()), 409, 'Use your own password recovery flow.');
        $temporaryPassword = Str::random(24).'A1';
        $user->forceFill(['password' => Hash::make($temporaryPassword)])->save();
        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }
        $audit->record($request, 'user.password_reset', $user);

        return response()->json(['temporary_password' => $temporaryPassword]);
    }
}
