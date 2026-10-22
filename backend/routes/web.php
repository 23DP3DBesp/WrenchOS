<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\EmailVerificationController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::prefix('api/auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:20,1');
    Route::middleware('auth')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });
});
Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->middleware('signed')->name('verification.verify');

Route::get('/reset-password/{token}', function (string $token) {
    $frontend = rtrim((string) env('FRONTEND_URL', config('app.url')), '/');
    $email = request()->query('email', '');

    return redirect($frontend.'/reset-password/'.rawurlencode($token).'?email='.rawurlencode((string) $email));
})->name('password.reset');
