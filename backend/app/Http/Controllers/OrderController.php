<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index()
    {
        return Order::latest()->get();
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'car' => 'required|string|max:255',
            'plate' => 'required|string|max:20',
            'customer' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
        ]);

        $order = Order::create([
            ...$validated,
            'status' => 'Waiting',
        ]);

        return response()->json($order, 201);
    }

    public function update(Request $request, Order $order)
    {
        $validated = $request->validate([
            'car' => 'required|string|max:255',
            'plate' => 'required|string|max:20',
            'customer' => 'required|string|max:255',
            'status' => 'required|string|max:50',
            'price' => 'required|numeric|min:0',
        ]);

        $order->update($validated);

        return response()->json($order);
    }

    public function destroy(Order $order)
    {
        $order->delete();

        return response()->noContent();
    }
}