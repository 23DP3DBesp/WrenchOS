<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Support\PlatformAuditLogger;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PlatformRecordsController extends Controller
{
    public function index(Request $request, int $serviceId, PlatformAuditLogger $audit): JsonResponse
    {
        $filters = $request->validate([
            'type' => ['required', Rule::in(['clients', 'vehicles', 'orders', 'appointments', 'memberships'])],
            'page' => ['nullable', 'integer', 'min:1'],
            'q' => ['nullable', 'string', 'max:120'],
        ]);
        $service = Service::withTrashed()->findOrFail($serviceId);
        $query = match ($filters['type']) {
            'clients' => DB::table('clients')->where('service_id', $serviceId)->select(['id', 'name', 'email', 'phone', 'created_at']),
            'vehicles' => DB::table('service_vehicles')->join('vehicles', 'vehicles.id', '=', 'service_vehicles.vehicle_id')
                ->leftJoin('clients', 'clients.id', '=', 'vehicles.client_id')
                ->where('service_vehicles.service_id', $serviceId)
                ->select(['vehicles.id', 'vehicles.make', 'vehicles.model', 'vehicles.year', 'vehicles.plate', 'vehicles.vin', 'vehicles.mileage', 'vehicles.customer_note', 'vehicles.customer_note_updated_at', 'clients.name as client_name']),
            'orders' => DB::table('orders')->where('service_id', $serviceId)
                ->select(['id', 'car', 'plate', 'customer', 'status', 'price', 'mileage', 'description', 'customer_request', 'created_at', 'completed_at']),
            'appointments' => DB::table('appointments')->where('service_id', $serviceId)
                ->select(['id', 'title', 'customer', 'phone', 'bay', 'starts_at', 'ends_at', 'status', 'notes']),
            'memberships' => DB::table('service_memberships')->join('users', 'users.id', '=', 'service_memberships.user_id')
                ->where('service_memberships.service_id', $serviceId)->select(['service_memberships.id', 'users.name', 'users.email', 'service_memberships.role', 'service_memberships.status', 'service_memberships.joined_at']),
        };
        $term = trim($filters['q'] ?? '');
        if ($term !== '') {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($term)).'%';
            $query->where(function (Builder $records) use ($filters, $pattern): void {
                $columns = match ($filters['type']) {
                    'clients' => ['name', 'email', 'phone'],
                    'vehicles' => ['vehicles.make', 'vehicles.model', 'vehicles.plate', 'vehicles.vin', 'clients.name'],
                    'orders' => ['car', 'plate', 'customer', 'status', 'description', 'customer_request'],
                    'appointments' => ['title', 'customer', 'phone', 'bay', 'status'],
                    'memberships' => ['users.name', 'users.email', 'service_memberships.role', 'service_memberships.status'],
                };
                foreach ($columns as $index => $column) {
                    $method = $index === 0 ? 'whereRaw' : 'orWhereRaw';
                    $records->{$method}("LOWER(COALESCE({$column}, '')) LIKE ? ESCAPE '!'", [$pattern]);
                }
            });
        }
        if ($filters['type'] === 'memberships') {
            $query->orderBy('users.name');
        } else {
            $query->orderByDesc($filters['type'] === 'vehicles' ? 'vehicles.id' : 'id');
        }
        $records = $query->paginate(20)->withQueryString();
        $audit->record($request, 'service.records_viewed', $service, ['type' => $filters['type'], 'page' => $records->currentPage()]);

        return response()->json([
            'service' => ['id' => $service->id, 'name' => $service->name, 'archived' => $service->trashed()],
            'type' => $filters['type'],
            'records' => $records,
        ]);
    }
}
