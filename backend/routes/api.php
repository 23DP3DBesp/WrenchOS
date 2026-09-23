<?php

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/orders', function () {
    return Order::all();
});

Route::post('/orders', function (Request $request) {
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
});