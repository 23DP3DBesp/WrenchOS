<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderLabour;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class OrderLabourController extends Controller
{
    public function index(Order $order): JsonResponse
    {
        return response()->json($order->labours()->orderByDesc('id')->get());
    }

    public function store(Request $request, Order $order): JsonResponse
    {
        return response()->json($order->labours()->create($this->validatedLabour($request))->fresh(), 201);
    }

    public function update(Request $request, Order $order, OrderLabour $labour): JsonResponse
    {
        $labour->update($this->validatedLabour($request));

        return response()->json($labour->fresh());
    }

    public function destroy(Order $order, OrderLabour $labour): Response
    {
        $labour->delete();

        return response()->noContent();
    }

    /** @return array<string, mixed> */
    private function validatedLabour(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:2000'],
            'customer_price' => ['required', 'numeric', 'min:0', 'max:999999.99', 'decimal:0,2'],
        ]);
    }
}
