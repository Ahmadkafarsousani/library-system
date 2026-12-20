<?php

use App\Http\Controllers\AuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Authentication Routes
|--------------------------------------------------------------------------
|
|
*/
Route::prefix('auth')->group(function (): void {
    // OTP generation & resend
    Route::middleware('throttle:otp')->group(function (): void {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/otp/resend', [AuthController::class, 'resendOtp']);
    });

    // Verification & login
    Route::middleware('throttle:auth')->group(function (): void {
        Route::post('/verify-otp', [AuthController::class, 'verifyOtp']);
        Route::post('/login', [AuthController::class, 'login']);
    });
});

/*
|--------------------------------------------------------------------------
| Protected Routes (Authenticated via Sanctum)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function (): void {
    // Session & current user
    Route::prefix('auth')->group(function (): void {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', fn (Request $request) => response()->json([
            'user' => $request->user(),
        ], 200));
    });

    /*
    |----------------------------------------------------------------------
    | Librarian Only Routes
    |----------------------------------------------------------------------
    */
    Route::middleware('role:librarian')->prefix('admin')->group(function (): void {
        // Book & member management endpoints will go here
    });

    /*
    |----------------------------------------------------------------------
    | Shared Authenticated Routes (Librarian & Member)
    |----------------------------------------------------------------------
    */
    Route::middleware('role:librarian,member')->group(function (): void {
        // Shared library endpoints (e.g., browsing books, borrowing) will go here
    });
});
