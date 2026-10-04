<?php

use App\Http\Controllers\ClientController;
use App\Http\Controllers\OrderAttachmentController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderLabourController;
use App\Http\Controllers\OrderNoteController;
use App\Http\Controllers\OrderPartController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\StaffUserController;
use App\Http\Controllers\VehicleController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'role:Admin,Mechanic'])->group(function () {
    Route::post('/orders/{order}/automatic-pricing', [OrderController::class, 'automaticPricing']);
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
        Route::get('/orders/{order}/attachments', [OrderAttachmentController::class, 'index']);
        Route::post('/orders/{order}/attachments', [OrderAttachmentController::class, 'store'])->middleware('throttle:30,1');
        Route::patch('/orders/{order}/attachments/{attachment}', [OrderAttachmentController::class, 'update']);
        Route::delete('/orders/{order}/attachments/{attachment}', [OrderAttachmentController::class, 'destroy']);
        Route::get('/orders/{order}/notes', [OrderNoteController::class, 'index']);
        Route::post('/orders/{order}/notes', [OrderNoteController::class, 'store']);
        Route::delete('/orders/{order}/notes/{note}', [OrderNoteController::class, 'destroy']);
        Route::get('/orders/{order}/parts', [OrderPartController::class, 'index']);
        Route::post('/orders/{order}/parts', [OrderPartController::class, 'store']);
        Route::put('/orders/{order}/parts/{part}', [OrderPartController::class, 'update']);
        Route::delete('/orders/{order}/parts/{part}', [OrderPartController::class, 'destroy']);
    });

    Route::scopeBindings()->group(function () {
        Route::get('/orders/{order}/labours', [OrderLabourController::class, 'index']);
        Route::post('/orders/{order}/labours', [OrderLabourController::class, 'store']);
        Route::put('/orders/{order}/labours/{labour}', [OrderLabourController::class, 'update']);
        Route::delete('/orders/{order}/labours/{labour}', [OrderLabourController::class, 'destroy']);
    });

});

Route::middleware(['auth:sanctum', 'role:Admin'])->group(function () {
    Route::get('/users', [StaffUserController::class, 'index']);
    Route::post('/users', [StaffUserController::class, 'store']);
});
Route::get('/portal', [PortalController::class, 'index'])->middleware(['auth:sanctum', 'role:User']);

Route::get('/orders/{order}/attachments/{attachment}/file', [OrderAttachmentController::class, 'file'])->middleware(['auth:sanctum', 'role:Admin,Mechanic,User'])->scopeBindings();
