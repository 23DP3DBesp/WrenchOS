<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Order::latest()->orderByDesc('id')->get());
    }

    public function show(Order $order): JsonResponse
    {
        return response()->json($order->load(['vehicle', 'client'])->setAttribute('pricing', $order->pricingSummary()));
    }

    public function updateStatus(Request $request, Order $order): JsonResponse
    {
        $validated = $request->validate(['status' => ['required', Rule::in(Order::STATUSES)]]);
        $order = DB::transaction(function () use ($order, $validated): Order {
            $current = Order::lockForUpdate()->findOrFail($order->id);
            $current->changeStatus($validated['status']);
            $current->save();

            return $current;
        });

        return $this->show($order->fresh());
    }

    public function vehicleOrders(Request $request, Vehicle $vehicle): JsonResponse
    {
        $request->validate(['page' => ['nullable', 'integer', 'min:1']]);

        return response()->json($vehicle->orders()->latest()->orderByDesc('id')->paginate(10));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validatedOrder($request);
        $order = new Order([...$validated, 'price' => $validated['price'] ?? 0, 'status' => 'Waiting']);
        $order->pricing_mode = array_key_exists('price', $validated) ? 'manual' : 'automatic';
        $order->save();

        return response()->json($order->fresh(), 201);
    }

    public function vehicleHistory(Request $request, Vehicle $vehicle): JsonResponse
    {
        $request->validate(['page' => ['nullable', 'integer', 'min:1']]);

        return response()->json($vehicle->orders()->where('status', 'Completed')
            ->orderByRaw('completed_at IS NULL')->orderByDesc('completed_at')->orderByDesc('id')->paginate(10));
    }

    public function update(Request $request, Order $order): JsonResponse
    {
        $order = DB::transaction(function () use ($request, $order): Order {
            $current = Order::lockForUpdate()->findOrFail($order->id);
            $validated = $this->validatedOrder($request, $current);
            $current->changeStatus($validated['status']);
            $current->fill($validated)->save();

            return $current;
        });

        return response()->json($order->fresh());
    }

    public function automaticPricing(Order $order): JsonResponse
    {
        DB::transaction(function () use ($order): void {
            $current = Order::lockForUpdate()->findOrFail($order->id);
            $current->pricing_mode = 'automatic';
            $current->recalculatePrice();
        });

        return $this->show($order->fresh());
    }

    public function destroy(Order $order): Response
    {
        $paths = $order->attachments()->pluck('path')->all();
        $order->delete();
        Storage::disk('local')->delete($paths);

        return response()->noContent();
    }

    /** @return array<string, mixed> */
    private function validatedOrder(Request $request, ?Order $order = null): array
    {
        $relationship = $request->validate(['vehicle_id' => ['sometimes', 'nullable', 'integer', 'exists:vehicles,id']]);
        $vehicleId = array_key_exists('vehicle_id', $relationship) ? $relationship['vehicle_id'] : $order?->vehicle_id;
        $rules = [
            'customer_request' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => $order?->pricing_mode === 'automatic' ? ['exclude'] : ['sometimes', 'required', 'numeric', 'min:0'],
            'mileage' => ['sometimes', 'nullable', 'integer', 'between:0,9999999'],
        ];
        if ($order) {
            $rules['status'] = ['required', Rule::in(Order::STATUSES)];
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
