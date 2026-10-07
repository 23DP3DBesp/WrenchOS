<?php

namespace App\Http\Controllers;

use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class VehicleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'page' => ['nullable', 'integer', 'min:1'],
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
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
        return response()->json($vehicle->load('client'));
    }

    public function update(Request $request, Vehicle $vehicle): JsonResponse
    {
        return response()->json($this->saveVehicle($request, $vehicle));
    }

    public function destroy(Vehicle $vehicle): Response
    {
        abort_if($vehicle->orders()->exists(), 409, 'This car has orders and cannot be deleted.');
        $vehicle->delete();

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
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
        ]);
        try {
            $vehicle->fill($validated)->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['vin' => 'The vin has already been taken.']);
        }

        return $vehicle->fresh()->load('client');
    }
}
