<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;


Route::post('/orders', function (Request $request) {
    return response()->json([
        'id' => 1003,
        'car' => $request->car,
        'plate' => $request->plate,
        'customer' => $request->customer,
        'status' => 'Waiting',
        'price' => $request->price,
    ], 201);
});