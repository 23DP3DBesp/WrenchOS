<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderLabour;
use App\Models\OrderPart;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class OrderPartController extends Controller
{
    public function suggestions(Request $request): JsonResponse
    {
        $data = $request->validate(['q' => ['required', 'string', 'min:2', 'max:255'], 'kind' => ['required', 'in:parts,labour']]);
        $model = $data['kind'] === 'labour' ? OrderLabour::class : OrderPart::class;
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($data['q'])).'%';

        return response()->json($model::query()->whereHas('order')->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern])->select('name')->distinct()->orderBy('name')->limit(10)->pluck('name'));
    }

    public function index(Order $order): JsonResponse
    {
        $parts = $order->parts()->orderByDesc('id')->get();
        if (request()->attributes->get('service_membership')?->role === 'employee') {
            $parts->each(fn (OrderPart $part) => $part->makeHidden(['purchase_price', 'margin']));
        }

        return response()->json($parts);
    }

    public function store(Request $request, Order $order): JsonResponse
    {
        $data = $this->validatedPart($request);
        $item = DB::transaction(function () use ($order, $data) {
            $current = Order::lockForUpdate()->findOrFail($order->id);
            $item = $current->parts()->create($data);
            $current->recalculatePrice();

            return $item;
        });

        return response()->json($item->fresh(), 201);
    }

    public function update(Request $request, Order $order, OrderPart $part): JsonResponse
    {
        $data = $this->validatedPart($request);
        DB::transaction(function () use ($order, $part, $data): void {
            $current = Order::lockForUpdate()->findOrFail($order->id);
            $current->parts()->findOrFail($part->id)->update($data);
            $current->recalculatePrice();
        });

        return response()->json($part->fresh());
    }

    public function destroy(Order $order, OrderPart $part): Response
    {
        DB::transaction(function () use ($order, $part): void {
            $current = Order::lockForUpdate()->findOrFail($order->id);
            $current->parts()->findOrFail($part->id)->delete();
            $current->recalculatePrice();
        });

        return response()->noContent();
    }

    /** @return array<string, mixed> */
    private function validatedPart(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'part_number' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:2000'],
            'purchase_price' => ['required', 'numeric', 'min:0', 'max:999999.99', 'decimal:0,2'],
            'customer_price' => ['required', 'numeric', 'min:0', 'max:999999.99', 'decimal:0,2'],
            'warranty_days' => ['nullable', 'integer', 'between:1,3650'],
        ]);
    }
}
