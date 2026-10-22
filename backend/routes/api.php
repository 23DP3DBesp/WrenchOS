<?php

use App\Http\Controllers\AdminOverviewController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AppointmentIntakeController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\LabourTemplateController;
use App\Http\Controllers\OrderActivityController;
use App\Http\Controllers\OrderAttachmentController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderLabourController;
use App\Http\Controllers\OrderNoteController;
use App\Http\Controllers\OrderPartController;
use App\Http\Controllers\PlatformAuditController;
use App\Http\Controllers\PlatformOverviewController;
use App\Http\Controllers\PlatformRecordsController;
use App\Http\Controllers\PlatformServiceController;
use App\Http\Controllers\PlatformUserController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\StaffUserController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\WorkshopSettingController;
use Illuminate\Support\Facades\Route;

Route::get('/platform/overview', PlatformOverviewController::class)
    ->middleware(['auth:sanctum', 'platform_creator']);
Route::middleware(['auth:sanctum', 'platform_creator'])->prefix('platform')->group(function (): void {
    Route::get('/services', [PlatformServiceController::class, 'index']);
    Route::post('/services', [PlatformServiceController::class, 'store']);
    Route::get('/services/{service}', [PlatformServiceController::class, 'show']);
    Route::get('/services/{service}/records', [PlatformRecordsController::class, 'index'])->middleware('throttle:60,1');
    Route::patch('/services/{service}', [PlatformServiceController::class, 'update']);
    Route::delete('/services/{service}', [PlatformServiceController::class, 'archive']);
    Route::post('/services/{service}/restore', [PlatformServiceController::class, 'restore']);
    Route::delete('/services/{service}/permanent', [PlatformServiceController::class, 'forceDelete']);
    Route::get('/users', [PlatformUserController::class, 'index']);
    Route::patch('/users/{user}', [PlatformUserController::class, 'update']);
    Route::post('/users/{user}/reset-password', [PlatformUserController::class, 'resetPassword']);
    Route::patch('/memberships/{membership}', [PlatformUserController::class, 'updateMembership']);
    Route::get('/audit/export', [PlatformAuditController::class, 'export'])->middleware('throttle:10,1');
    Route::get('/audit', PlatformAuditController::class);
});
Route::post('/auth/password/forgot', [AuthController::class, 'sendPasswordResetLink'])->middleware('throttle:5,1');
Route::post('/auth/password/reset', [AuthController::class, 'resetPassword'])->middleware('throttle:10,1');
Route::post('/auth/email/verification-notification', [EmailVerificationController::class, 'send'])
    ->middleware(['auth:sanctum', 'throttle:6,1']);

Route::middleware(['auth:sanctum', 'service', 'role:Admin,Mechanic'])->group(function () {
    Route::get('/item-suggestions', [OrderPartController::class, 'suggestions']);
    Route::get('/dashboard', [DashboardController::class, 'index']);
    Route::get('/labour-templates', [LabourTemplateController::class, 'index']);
    Route::get('/appointments/{appointment}', [AppointmentController::class, 'show']);
    Route::post('/appointments/{appointment}/intake', [AppointmentIntakeController::class, 'store']);
    Route::post('/appointments', [AppointmentController::class, 'store']);
    Route::put('/appointments/{appointment}', [AppointmentController::class, 'update']);
    Route::get('/settings', [WorkshopSettingController::class, 'show']);
    Route::get('/activity', [OrderActivityController::class, 'index']);
    Route::get('/appointments', [AppointmentController::class, 'index']);
    Route::get('/documents', [DocumentController::class, 'index']);
    Route::get('/documents/{order}', [DocumentController::class, 'show']);
    Route::get('/orders/{order}', [OrderController::class, 'show']);
    Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus']);
    Route::get('/orders', [OrderController::class, 'index']);
    Route::get('/search', SearchController::class);
    Route::post('/orders', [OrderController::class, 'store']);
    Route::get('/clients', [ClientController::class, 'index']);
    Route::get('/clients/{client}', [ClientController::class, 'show']);
    Route::apiResource('vehicles', VehicleController::class)->except(['destroy']);
    Route::put('/vehicles/{vehicle}/service-plan', [VehicleController::class, 'updateServicePlan']);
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
        Route::post('/orders/{order}/parts', [OrderPartController::class, 'store'])->middleware('service_admin');
        Route::put('/orders/{order}/parts/{part}', [OrderPartController::class, 'update'])->middleware('service_admin');
        Route::delete('/orders/{order}/parts/{part}', [OrderPartController::class, 'destroy'])->middleware('service_admin');
    });

    Route::scopeBindings()->group(function () {
        Route::get('/orders/{order}/labours', [OrderLabourController::class, 'index']);
        Route::post('/orders/{order}/labours', [OrderLabourController::class, 'store'])->middleware('service_admin');
        Route::put('/orders/{order}/labours/{labour}', [OrderLabourController::class, 'update'])->middleware('service_admin');
        Route::delete('/orders/{order}/labours/{labour}', [OrderLabourController::class, 'destroy'])->middleware('service_admin');
    });

});

Route::middleware(['auth:sanctum', 'service', 'role:Admin'])->group(function (): void {
    Route::put('/orders/{order}', [OrderController::class, 'update']);
    Route::delete('/orders/{order}', [OrderController::class, 'destroy']);
    Route::post('/orders/{order}/automatic-pricing', [OrderController::class, 'automaticPricing']);
    Route::post('/clients', [ClientController::class, 'store']);
    Route::put('/clients/{client}', [ClientController::class, 'update']);
    Route::patch('/clients/{client}', [ClientController::class, 'update']);
    Route::delete('/clients/{client}', [ClientController::class, 'destroy']);
    Route::delete('/vehicles/{vehicle}', [VehicleController::class, 'destroy']);
});

Route::middleware(['auth:sanctum', 'service', 'role:Admin'])->group(function () {
    Route::get('/admin/overview', AdminOverviewController::class);
    Route::apiResource('labour-templates', LabourTemplateController::class)->only(['store', 'update', 'destroy']);
    Route::put('/settings', [WorkshopSettingController::class, 'update']);
    Route::get('/reports', [ReportController::class, 'index']);
    Route::get('/reports/export', [ReportController::class, 'export']);
    Route::get('/users', [StaffUserController::class, 'index']);
    Route::get('/admin/audit', [StaffUserController::class, 'audit']);
    Route::post('/users/{user}/reset-password', [StaffUserController::class, 'resetPassword']);
    Route::patch('/users/{user}', [StaffUserController::class, 'update']);
    Route::post('/users', [StaffUserController::class, 'store']);
});
Route::get('/portal', [PortalController::class, 'index'])->middleware(['auth:sanctum', 'role:User']);
Route::patch('/portal/vehicles/{vehicle}/note', [PortalController::class, 'updateVehicleNote'])->middleware(['auth:sanctum', 'role:User', 'throttle:30,1']);

Route::get('/orders/{order}/attachments/{attachment}/file', [OrderAttachmentController::class, 'file'])->middleware(['auth:sanctum', 'service', 'role:Admin,Mechanic,User'])->scopeBindings();
