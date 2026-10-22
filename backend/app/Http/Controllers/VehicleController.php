<?php

namespace App\Http\Controllers;

use App\Models\Vehicle;
use App\Models\VehicleServicePlan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class VehicleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'page' => ['nullable', 'integer', 'min:1'],
            'client_id' => ['nullable', 'integer', Rule::exists('clients', 'id')->where('service_id', (int) $request->attributes->get('service_id'))],
        ]);
        $query = Vehicle::query()->with('client')->orderBy('make')->orderBy('model')->orderBy('id');
        if (isset($validated['client_id'])) {
            $query->where('client_id', $validated['client_id']);
        }
        $term = trim($validated['q'] ?? '');
        if ($term !== '') {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($term)).'%';
            $query->where(function (Builder $query) use ($pattern): void {
                $query->whereRaw("LOWER(make) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(model) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(REPLACE(REPLACE(plate, '-', ''), ' ', '')) LIKE ? ESCAPE '!'", [str_replace(['-', ' '], '', $pattern)])
                    ->orWhereRaw("LOWER(vin) LIKE ? ESCAPE '!'", [$pattern]);
            });
        }

        return response()->json($query->paginate(20)->withQueryString());
    }

    public function store(Request $request): JsonResponse
    {
        return response()->json($this->saveVehicle($request, new Vehicle), 201);
    }

    public function show(Vehicle $vehicle): JsonResponse
    {
        $vehicle->load(['client', 'servicePlan' => fn ($query) => $query->where('service_id', (int) request()->attributes->get('service_id'))]);
        $plan = $vehicle->servicePlan;
        $vehicle->setAttribute('next_service_overdue', $plan && (($plan->next_service_date !== null && $plan->next_service_date->lte(today()))
            || ($plan->next_service_mileage !== null && $vehicle->mileage !== null && $vehicle->mileage >= $plan->next_service_mileage)));

        return response()->json($vehicle);
    }

    public function updateServicePlan(Request $request, Vehicle $vehicle): JsonResponse
    {
        $data = $request->validate([
            'deferred_recommendation' => ['nullable', 'string', 'max:2000'],
            'next_service_date' => ['nullable', 'date'],
            'next_service_mileage' => ['nullable', 'integer', 'between:0,9999999'],
            'next_service_note' => ['nullable', 'string', 'max:500'],
        ]);
        $data = array_map(static fn ($value) => is_string($value) && trim($value) === '' ? null : $value, $data);
        $plan = VehicleServicePlan::query()->updateOrCreate(
            ['service_id' => (int) $request->attributes->get('service_id'), 'vehicle_id' => $vehicle->id],
            $data,
        );

        return response()->json($plan);
    }

    public function update(Request $request, Vehicle $vehicle): JsonResponse
    {
        return response()->json($this->saveVehicle($request, $vehicle));
    }

    public function destroy(Vehicle $vehicle): Response
    {
        abort_if($vehicle->orders()->exists() || $vehicle->customer_note !== null, 409, 'This car has orders or a customer note and cannot be deleted.');
        DB::transaction(function () use ($vehicle): void {
            DB::table('service_vehicles')->where('vehicle_id', $vehicle->id)->delete();
            $vehicle->delete();
        });

        return response()->noContent();
    }

    private function saveVehicle(Request $request, Vehicle $vehicle): Vehicle
    {
        foreach (['plate', 'vin'] as $field) {
            if (is_string($request->input($field))) {
                $request->merge([$field => mb_strtoupper(trim($request->input($field)))]);
            }
        }
        $validated = $request->validate([
            'make' => ['required', 'string', 'max:100'],
            'model' => ['required', 'string', 'max:100'],
            'year' => ['nullable', 'integer', 'between:1886,'.(now()->year + 1)],
            'plate' => ['nullable', 'string', 'max:32'],
            'vin' => ['nullable', 'string', 'max:32', 'regex:/^[A-Z0-9]+$/', Rule::unique('vehicles')->ignore($vehicle)],
            'mileage' => ['nullable', 'integer', 'between:0,9999999'],
            'fuel' => ['nullable', 'string', 'max:40'],
            'client_id' => ['nullable', 'integer', Rule::exists('clients', 'id')->where('service_id', (int) $request->attributes->get('service_id'))],
        ]);
        if ($vehicle->exists && $request->attributes->get('service_membership')?->role === 'employee'
            && array_key_exists('client_id', $validated) && $validated['client_id'] !== $vehicle->client_id) {
            abort(403, 'Only the service administrator can change a vehicle owner.');
        }
        try {
            $vehicle->fill($validated)->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['vin' => 'The vin has already been taken.']);
        }

        return $vehicle->fresh()->load('client');
    }
}
