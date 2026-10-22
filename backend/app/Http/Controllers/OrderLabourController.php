<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderLabour;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class OrderLabourController extends Controller
{
    public function index(Order $order): JsonResponse
    {
        return response()->json($order->labours()->orderByDesc('id')->get());
    }

    public function store(Request $request, Order $order): JsonResponse
    {
        $data = $this->validatedLabour($request);
        $item = DB::transaction(function () use ($order, $data) {
            $current = Order::lockForUpdate()->findOrFail($order->id);
            $item = $current->labours()->create($data);
            $current->recalculatePrice();

            return $item;
        });

        return response()->json($item->fresh(), 201);
    }

    public function update(Request $request, Order $order, OrderLabour $labour): JsonResponse
    {
        $data = $this->validatedLabour($request);
        DB::transaction(function () use ($order, $labour, $data): void {
            $current = Order::lockForUpdate()->findOrFail($order->id);
            $current->labours()->findOrFail($labour->id)->update($data);
            $current->recalculatePrice();
        });

        return response()->json($labour->fresh());
    }

    public function destroy(Order $order, OrderLabour $labour): Response
    {
        DB::transaction(function () use ($order, $labour): void {
            $current = Order::lockForUpdate()->findOrFail($order->id);
            $current->labours()->findOrFail($labour->id)->delete();
            $current->recalculatePrice();
        });

        return response()->noContent();
    }

    /** @return array<string, mixed> */
    private function validatedLabour(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:2000'],
            'customer_price' => ['required', 'numeric', 'min:0', 'max:999999.99', 'decimal:0,2'],
            'warranty_days' => ['nullable', 'integer', 'between:1,3650'],
        ]);
    }
}
