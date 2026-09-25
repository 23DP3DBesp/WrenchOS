<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Order::latest()->orderByDesc('id')->get());
    }

    public function vehicleOrders(Request $request, Vehicle $vehicle): JsonResponse
    {
        $request->validate(['page' => ['nullable', 'integer', 'min:1']]);

        return response()->json($vehicle->orders()->latest()->orderByDesc('id')->paginate(10));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validatedOrder($request);
        $order = Order::create([...$validated, 'status' => 'Waiting']);

        return response()->json($order->fresh(), 201);
    }

    public function update(Request $request, Order $order): JsonResponse
    {
        $order->update($this->validatedOrder($request, $order));

        return response()->json($order->fresh());
    }

    public function destroy(Order $order): Response
    {
        $order->delete();

        return response()->noContent();
    }

    /** @return array<string, mixed> */
    private function validatedOrder(Request $request, ?Order $order = null): array
    {
        $relationship = $request->validate(['vehicle_id' => ['sometimes', 'nullable', 'integer', 'exists:vehicles,id']]);
        $vehicleId = array_key_exists('vehicle_id', $relationship) ? $relationship['vehicle_id'] : $order?->vehicle_id;
        $rules = [
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['required', 'numeric', 'min:0'],
            'mileage' => ['sometimes', 'nullable', 'integer', 'between:0,9999999'],
        ];
        if ($order) {
            $rules['status'] = ['required', Rule::in(['Waiting', 'In Progress', 'Waiting for Parts', 'Ready', 'Completed', 'Cancelled'])];
        }
        if (! $vehicleId) {
            $rules += [
                'car' => ['required', 'string', 'max:255'],
                'plate' => ['required', 'string', 'max:20'],
                'customer' => ['required', 'string', 'max:255'],
            ];
        }
        $validated = $request->validate($rules);
        $validated['vehicle_id'] = $vehicleId;
        if ($vehicleId && (int) $vehicleId !== $order?->vehicle_id) {
            $vehicle = Vehicle::with('client')->findOrFail($vehicleId);
            $validated += [
                'car' => trim($vehicle->make.' '.$vehicle->model),
                'plate' => $vehicle->plate ?? '',
                'customer' => $vehicle->client?->name ?? '',
                'client_id' => $vehicle->client_id,
                'mileage' => $vehicle->mileage,
            ];
        } elseif (! $vehicleId) {
            $validated['client_id'] = null;
        }

        return $validated;
    }
}
