<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderPart;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class OrderPartController extends Controller
{
    public function index(Order $order): JsonResponse
    {
        return response()->json($order->parts()->orderByDesc('id')->get());
    }

    public function store(Request $request, Order $order): JsonResponse
    {
        return response()->json($order->parts()->create($this->validatedPart($request))->fresh(), 201);
    }

    public function update(Request $request, Order $order, OrderPart $part): JsonResponse
    {
        $part->update($this->validatedPart($request));

        return response()->json($part->fresh());
    }

    public function destroy(Order $order, OrderPart $part): Response
    {
        $part->delete();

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
        ]);
    }
}
