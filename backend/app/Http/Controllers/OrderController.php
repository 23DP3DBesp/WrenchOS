<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderPart;
use App\Models\Vehicle;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    private const MECHANIC_STATUS_TRANSITIONS = [
        'Waiting' => ['In Progress', 'Waiting for Parts'],
        'In Progress' => ['Waiting for Parts', 'Ready'],
        'Waiting for Parts' => ['In Progress', 'Ready'],
        'Ready' => ['In Progress', 'Completed'],
        'Completed' => [],
        'Cancelled' => [],
    ];

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'paginated' => ['nullable', 'boolean'], 'page' => ['nullable', 'integer', 'min:1'],
            'q' => ['nullable', 'string', 'max:255'], 'status' => ['nullable', Rule::in(Order::STATUSES)],
            'active' => ['nullable', 'boolean'],
        ]);
        $query = Order::query();
        $search = ltrim(trim($data['q'] ?? ''), '#');
        if ($search !== '') {
            $query->where(function ($query) use ($search): void {
                $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($search)).'%';
                $query->whereRaw("LOWER(car) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(customer) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(REPLACE(REPLACE(plate, '-', ''), ' ', '')) LIKE ? ESCAPE '!'", [str_replace(['-', ' '], '', $pattern)]);
                if (ctype_digit($search)) {
                    $query->orWhere('id', (int) $search);
                }
            });
        }
        if (! empty($data['status'])) {
            $query->where('status', $data['status']);
        }
        if ($request->boolean('active')) {
            $query->whereNotIn('status', ['Completed', 'Cancelled']);
        }
        $query->latest()->orderByDesc('id');

        return response()->json($request->boolean('paginated') ? $query->paginate(20) : $query->get());
    }

    public function show(Order $order): JsonResponse
    {
        $pricing = $order->pricingSummary();
        if (request()->attributes->get('service_membership')?->role === 'employee') {
            unset($pricing['purchase'], $pricing['parts_margin']);
        }

        return response()->json($order->load(['vehicle', 'client', 'appointment:id,order_id,phone'])->setAttribute('pricing', $pricing));
    }

    public function updateStatus(Request $request, Order $order): JsonResponse
    {
        $validated = $request->validate(['status' => ['required', Rule::in(Order::STATUSES)], 'expected_status' => ['sometimes', Rule::in(Order::STATUSES)]]);
        if ($request->attributes->get('service_membership')?->role === 'employee') {
            abort_unless($validated['status'] === $order->status
                || in_array($validated['status'], self::MECHANIC_STATUS_TRANSITIONS[$order->status] ?? [], true), 403);
        }
        $order = DB::transaction(function () use ($order, $validated): Order {
            $current = Order::lockForUpdate()->findOrFail($order->id);
            if (isset($validated['expected_status'])) {
                abort_if($current->status !== $validated['expected_status'], 409, 'The status changed. Refresh before trying again.');
            }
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
        $request->validate(['request_id' => ['nullable', 'uuid']]);
        $requestId = $request->input('request_id');
        if ($requestId && ($existing = Order::where('request_id', $requestId)->first())) {
            abort_unless($existing->created_by === $request->user()->id, 409);

            return response()->json($existing);
        }
        $validated = $this->validatedOrder($request);
        $order = new Order([...$validated, 'price' => $validated['price'] ?? 0, 'status' => 'Waiting']);
        $order->pricing_mode = array_key_exists('price', $validated) ? 'manual' : 'automatic';
        $order->request_id = $requestId;
        $order->created_by = $request->user()->id;
        try {
            DB::transaction(fn () => $order->save());
        } catch (UniqueConstraintViolationException $exception) {
            $existing = $requestId ? Order::where('request_id', $requestId)->where('created_by', $request->user()->id)->first() : null;
            if (! $existing) {
                throw $exception;
            }

            return response()->json($existing);
        }

        return response()->json($order->fresh(), 201);
    }

    public function vehicleHistory(Request $request, Vehicle $vehicle): JsonResponse
    {
        $request->validate(['page' => ['nullable', 'integer', 'min:1']]);

        $history = $vehicle->orders()->with([
            'parts:id,order_id,name,part_number,note,customer_price,warranty_days,created_at',
            'labours:id,order_id,name,note,customer_price,warranty_days,created_at',
        ])->where('status', 'Completed')
            ->orderByRaw('completed_at IS NULL')->orderByDesc('completed_at')->orderByDesc('id')->paginate(10);

        $history->getCollection()->each(function (Order $order): void {
            $completedAt = $order->completed_at;
            foreach (['parts', 'labours'] as $relation) {
                $order->{$relation}->each(function ($item) use ($completedAt): void {
                    $item->setAttribute('warranty_expires_at', $item->warranty_days && $completedAt
                        ? $completedAt->copy()->addDays($item->warranty_days)->toDateString()
                        : null);
                    if ($item instanceof OrderPart) {
                        $item->makeHidden(['purchase_price', 'margin']);
                    }
                });
            }
        });

        return response()->json($history);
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
        $paths = DB::transaction(function () use ($order): array {
            $paths = $order->attachments()->pluck('path')->all();
            $order->delete();

            return $paths;
        });
        Storage::disk('local')->delete($paths);

        return response()->noContent();
    }

    /** @return array<string, mixed> */
    private function validatedOrder(Request $request, ?Order $order = null): array
    {
        $relationship = $request->validate(['vehicle_id' => ['sometimes', 'nullable', 'integer', Rule::exists('service_vehicles', 'vehicle_id')->where('service_id', (int) $request->attributes->get('service_id'))]]);
        $vehicleId = array_key_exists('vehicle_id', $relationship) ? $relationship['vehicle_id'] : $order?->vehicle_id;
        $rules = [
            'customer_request' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => $order?->pricing_mode === 'automatic' ? ['exclude'] : ['sometimes', 'required', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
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
