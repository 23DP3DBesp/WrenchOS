<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\ServiceMembership;
use App\Models\User;
use App\Support\PlatformAuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PlatformServiceController extends Controller
{
    public function index(Request $request, PlatformAuditLogger $audit): JsonResponse
    {
        $filters = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'q' => ['nullable', 'string', 'max:255'],
            'approval_status' => ['nullable', Rule::in(Service::APPROVAL_STATUSES)],
            'operational_status' => ['nullable', Rule::in(Service::OPERATIONAL_STATUSES)],
            'archived' => ['nullable', 'boolean'],
        ]);
        $query = Service::query()->orderBy('name');
        if (filter_var($filters['archived'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $query = Service::onlyTrashed()->orderBy('name');
        }
        if (! empty($filters['q'])) {
            $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($filters['q'])).'%';
            $query->where(fn (Builder $services) => $services
                ->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$term])
                ->orWhereRaw("LOWER(country_code) LIKE ? ESCAPE '!'", [$term])
                ->orWhereRaw("LOWER(COALESCE(registration_number, '')) LIKE ? ESCAPE '!'", [$term])
                ->orWhereRaw("LOWER(COALESCE(contact_email, '')) LIKE ? ESCAPE '!'", [$term]));
        }
        if (isset($filters['approval_status'])) {
            $query->where('approval_status', $filters['approval_status']);
        }
        if (isset($filters['operational_status'])) {
            $query->where('operational_status', $filters['operational_status']);
        }

        $services = $query->paginate(20)->withQueryString();
        $services->getCollection()->transform(fn (Service $service): array => $this->present($service));
        $audit->record($request, 'service.listed', details: ['page' => $services->currentPage()]);

        return response()->json($services);
    }

    public function store(Request $request, PlatformAuditLogger $audit): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'country_code' => ['required', 'string', 'size:2', 'alpha'],
            'address' => ['nullable', 'string', 'max:500'],
            'registration_number' => ['nullable', 'string', 'max:100'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'admin_email' => ['required', 'email', 'exists:users,email'],
        ]);
        $service = DB::transaction(function () use ($data, $request, $audit): Service {
            $admin = User::query()->lockForUpdate()->where('email', $data['admin_email'])->firstOrFail();
            if (! $admin->is_active || $admin->system_role !== null) {
                throw ValidationException::withMessages(['admin_user_id' => 'Choose an active regular account.']);
            }
            $service = Service::query()->create([
                ...collect($data)->except('admin_email')->all(),
                'country_code' => strtoupper($data['country_code']),
                'approval_status' => 'approved',
                'operational_status' => 'active',
            ]);
            ServiceMembership::query()->create([
                'service_id' => $service->id,
                'user_id' => $admin->id,
                'role' => 'service_admin',
                'status' => 'active',
                'joined_at' => now(),
            ]);
            DB::table('workshop_settings')->insert([
                'service_id' => $service->id,
                'name' => $service->name,
                'email' => $service->contact_email,
                'phone' => $service->contact_phone,
                'address' => $service->address,
                'timezone' => 'Europe/Riga',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $audit->record($request, 'service.created', $service, ['name' => $service->name, 'admin_user_id' => $admin->id]);

            return $service;
        });
        $admin = User::query()->findOrFail(ServiceMembership::query()->where('service_id', $service->id)->where('role', 'service_admin')->value('user_id'));
        if (! $admin->hasVerifiedEmail()) {
            $admin->sendEmailVerificationNotification();
        }

        return response()->json($this->present($service), 201);
    }

    public function show(Request $request, int $serviceId, PlatformAuditLogger $audit): JsonResponse
    {
        $service = Service::withTrashed()->findOrFail($serviceId);
        $audit->record($request, 'service.viewed', $service, ['archived' => $service->trashed()]);

        return response()->json($this->present($service, true));
    }

    public function update(Request $request, int $serviceId, PlatformAuditLogger $audit): JsonResponse
    {
        $service = Service::query()->findOrFail($serviceId);
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:160'],
            'country_code' => ['sometimes', 'required', 'string', 'size:2', 'alpha'],
            'address' => ['sometimes', 'nullable', 'string', 'max:500'],
            'registration_number' => ['sometimes', 'nullable', 'string', 'max:100'],
            'contact_email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'contact_phone' => ['sometimes', 'nullable', 'string', 'max:40'],
            'approval_status' => ['sometimes', 'required', Rule::in(Service::APPROVAL_STATUSES)],
            'operational_status' => ['sometimes', 'required', Rule::in(Service::OPERATIONAL_STATUSES)],
        ]);
        abort_if($data === [], 422, 'Choose service information to change.');
        if (isset($data['country_code'])) {
            $data['country_code'] = strtoupper($data['country_code']);
        }
        DB::transaction(function () use ($service, $data, $request, $audit): void {
            $before = $service->only(array_keys($data));
            $service->fill($data)->save();
            $settings = [];
            foreach (['name' => 'name', 'contact_email' => 'email', 'contact_phone' => 'phone', 'address' => 'address'] as $serviceField => $settingsField) {
                if (array_key_exists($serviceField, $data)) {
                    $settings[$settingsField] = $data[$serviceField];
                }
            }
            if ($settings !== []) {
                $settings['updated_at'] = now();
                DB::table('workshop_settings')->where('service_id', $service->id)->update($settings);
            }
            $changes = array_filter($service->only(array_keys($data)), fn ($value, $key) => $before[$key] !== $value, ARRAY_FILTER_USE_BOTH);
            $audit->record($request, 'service.updated', $service, ['changes' => $changes]);
        });

        return response()->json($this->present($service->fresh()));
    }

    public function archive(Request $request, int $serviceId, PlatformAuditLogger $audit): JsonResponse
    {
        $service = Service::query()->findOrFail($serviceId);
        $this->confirmServiceName($request, $service);
        DB::transaction(function () use ($request, $service, $audit): void {
            $service->delete();
            $audit->record($request, 'service.archived', $service, ['name' => $service->name]);
        });

        return response()->json(['message' => 'Service archived. Its records remain preserved.']);
    }

    public function restore(Request $request, int $serviceId, PlatformAuditLogger $audit): JsonResponse
    {
        $service = Service::withTrashed()->findOrFail($serviceId);
        abort_unless($service->trashed(), 409, 'Service is not archived.');
        $this->confirmServiceName($request, $service);
        $service->restore();
        $audit->record($request, 'service.restored', $service, ['name' => $service->name]);

        return response()->json($this->present($service->fresh()));
    }

    public function forceDelete(Request $request, int $serviceId, PlatformAuditLogger $audit): JsonResponse
    {
        $service = Service::withTrashed()->findOrFail($serviceId);
        abort_unless($service->trashed(), 409, 'Archive the service before permanently deleting it.');
        $this->confirmServiceName($request, $service);
        $serviceId = $service->id;
        DB::transaction(function () use ($request, $service, $serviceId, $audit): void {
            foreach (['clients', 'orders', 'appointments', 'labour_templates', 'workshop_settings', 'order_activities'] as $table) {
                if (DB::table($table)->where('service_id', $serviceId)->exists()) {
                    throw ValidationException::withMessages(['service' => 'Permanent deletion is allowed only for an empty service. Archive it to preserve its records.']);
                }
            }
            if (DB::table('service_vehicles')->where('service_id', $serviceId)->exists()) {
                throw ValidationException::withMessages(['service' => 'Permanent deletion is allowed only for an empty service. Archive it to preserve its vehicles.']);
            }
            $audit->record($request, 'service.permanently_deleted', $service, ['name' => $service->name]);
            $service->forceDelete();
        });

        return response()->json(['message' => 'Empty service permanently deleted.']);
    }

    /** @return array<string, mixed> */
    private function present(Service $service, bool $withDetails = false): array
    {
        $id = $service->id;
        $counts = [
            'memberships_count' => DB::table('service_memberships')->where('service_id', $id)->where('status', '!=', 'revoked')->count(),
            'clients_count' => DB::table('clients')->where('service_id', $id)->count(),
            'vehicles_count' => DB::table('service_vehicles')->where('service_id', $id)->count(),
            'orders_count' => DB::table('orders')->where('service_id', $id)->count(),
            'appointments_count' => DB::table('appointments')->where('service_id', $id)->count(),
        ];
        $payload = [...$service->only(['id', 'name', 'country_code', 'address', 'registration_number', 'contact_email', 'contact_phone', 'approval_status', 'operational_status', 'created_at', 'deleted_at']), ...$counts];
        if ($withDetails) {
            $payload['memberships'] = DB::table('service_memberships')->join('users', 'users.id', '=', 'service_memberships.user_id')
                ->where('service_memberships.service_id', $id)->where('service_memberships.status', '!=', 'revoked')
                ->orderBy('users.name')->get(['service_memberships.id', 'users.id as user_id', 'users.name', 'users.email', 'service_memberships.role', 'service_memberships.status', 'service_memberships.joined_at']);
        }

        return $payload;
    }

    private function confirmServiceName(Request $request, Service $service): void
    {
        $data = $request->validate(['confirmation' => ['required', 'string', 'max:160']]);
        abort_unless(hash_equals($service->name, $data['confirmation']), 422, 'Enter the exact service name to confirm.');
    }
}
