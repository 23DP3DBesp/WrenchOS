<?php

use App\Http\Controllers\ClientController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderPartController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\VehicleController;
use Illuminate\Support\Facades\Route;

Route::get('/orders/{order}', [OrderController::class, 'show']);
Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus']);
Route::get('/orders', [OrderController::class, 'index']);
Route::get('/search', SearchController::class);
Route::post('/orders', [OrderController::class, 'store']);
Route::put('/orders/{order}', [OrderController::class, 'update']);
Route::delete('/orders/{order}', [OrderController::class, 'destroy']);

Route::apiResource('clients', ClientController::class);
Route::apiResource('vehicles', VehicleController::class);
Route::get('/vehicles/{vehicle}/orders', [OrderController::class, 'vehicleOrders']);
Route::get('/vehicles/{vehicle}/history', [OrderController::class, 'vehicleHistory']);

Route::scopeBindings()->group(function () {
    Route::get('/orders/{order}/parts', [OrderPartController::class, 'index']);
    Route::post('/orders/{order}/parts', [OrderPartController::class, 'store']);
    Route::put('/orders/{order}/parts/{part}', [OrderPartController::class, 'update']);
    Route::delete('/orders/{order}/parts/{part}', [OrderPartController::class, 'destroy']);
});
