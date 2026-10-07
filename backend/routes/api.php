<?php

use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AppointmentIntakeController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\LabourTemplateController;
use App\Http\Controllers\OrderActivityController;
use App\Http\Controllers\OrderAttachmentController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderLabourController;
use App\Http\Controllers\OrderNoteController;
use App\Http\Controllers\OrderPartController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\StaffUserController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\WorkshopSettingController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'role:Admin,Mechanic'])->group(function () {
    Route::get('/item-suggestions', [OrderPartController::class, 'suggestions']);
    Route::get('/dashboard', [DashboardController::class, 'index']);
    Route::get('/labour-templates', [LabourTemplateController::class, 'index']);
    Route::get('/appointments/{appointment}', [AppointmentController::class, 'show']);
    Route::post('/appointments/{appointment}/intake', [AppointmentIntakeController::class, 'store']);
    Route::get('/settings', [WorkshopSettingController::class, 'show']);
    Route::get('/activity', [OrderActivityController::class, 'index']);
    Route::get('/appointments', [AppointmentController::class, 'index']);
    Route::post('/appointments', [AppointmentController::class, 'store']);
    Route::put('/appointments/{appointment}', [AppointmentController::class, 'update']);
    Route::get('/documents', [DocumentController::class, 'index']);
    Route::get('/documents/{order}', [DocumentController::class, 'show']);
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
    Route::apiResource('labour-templates', LabourTemplateController::class)->only(['store', 'update', 'destroy']);
    Route::put('/settings', [WorkshopSettingController::class, 'update']);
    Route::get('/reports', [ReportController::class, 'index']);
    Route::get('/reports/export', [ReportController::class, 'export']);
    Route::get('/users', [StaffUserController::class, 'index']);
    Route::patch('/users/{user}', [StaffUserController::class, 'update']);
    Route::post('/users', [StaffUserController::class, 'store']);
});
Route::get('/portal', [PortalController::class, 'index'])->middleware(['auth:sanctum', 'role:User']);

Route::get('/orders/{order}/attachments/{attachment}/file', [OrderAttachmentController::class, 'file'])->middleware(['auth:sanctum', 'role:Admin,Mechanic,User'])->scopeBindings();
