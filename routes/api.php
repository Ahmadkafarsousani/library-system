<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\OrderController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Authentication Routes
|--------------------------------------------------------------------------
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
        Route::prefix('books')->group(function (): void {
            Route::post('/', [BookController::class, 'store']);
            Route::match(['put', 'patch'], '/{book}', [BookController::class, 'update']);
            Route::delete('/{book}', [BookController::class, 'destroy']);
            Route::post('/{id}/restore', [BookController::class, 'restore']);
        });

        Route::prefix('categories')->group(function (): void {
            Route::post('/', [CategoryController::class, 'store']);
            Route::match(['put', 'patch'], '/{category}', [CategoryController::class, 'update']);
            Route::delete('/{category}', [CategoryController::class, 'destroy']);
        });

        Route::prefix('orders')->group(function (): void {
            Route::get('/', [OrderController::class, 'adminIndex']);
            Route::get('/{order}', [OrderController::class, 'adminShow']);
            Route::patch('/{order}/status', [OrderController::class, 'updateStatus']);
            Route::patch('/{order}/payment', [OrderController::class, 'updatePayment']);
        });
    });

    /*
    |----------------------------------------------------------------------
    | Borrower Only Routes
    |----------------------------------------------------------------------
    */
    Route::middleware('role:borrower')->group(function (): void {
        Route::prefix('orders')->group(function (): void {
            Route::get('/', [OrderController::class, 'index']);
            Route::post('/', [OrderController::class, 'store']);
            Route::get('/{order}', [OrderController::class, 'show']);
            Route::patch('/{order}/cancel', [OrderController::class, 'cancel']);
        });

        Route::prefix('favorites')->group(function (): void {
            Route::get('/', [FavoriteController::class, 'index']);
            Route::post('/{book}', [FavoriteController::class, 'store']);
            Route::delete('/{book}', [FavoriteController::class, 'destroy']);
        });
    });

    /*
    |----------------------------------------------------------------------
    | Shared Authenticated Routes (Librarian & Borrower)
    |----------------------------------------------------------------------
    */
    Route::middleware('role:librarian,borrower')->group(function (): void {
        Route::prefix('books')->group(function (): void {
            Route::get('/', [BookController::class, 'index']);
            Route::get('/{book}', [BookController::class, 'show']);
        });

        Route::prefix('categories')->group(function (): void {
            Route::get('/', [CategoryController::class, 'index']);
        });
    });
});
