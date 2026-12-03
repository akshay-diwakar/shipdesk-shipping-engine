<?php

use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\RazorpayWebhookController;
use App\Http\Controllers\Api\V1\Admin\AdminSellerController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\RateController;
use App\Http\Controllers\Api\V1\ShipmentController;
use App\Http\Controllers\Api\V1\WalletController;
use Illuminate\Support\Facades\Route;

// Health check endpoint
Route::get('/health', HealthController::class);

// Public webhook endpoints
Route::post('/webhooks/razorpay', [RazorpayWebhookController::class, 'handle']);

Route::prefix('v1')->group(function () {
    // Authentication endpoints
    Route::prefix('auth')->group(function () {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login']);

        Route::middleware('auth:sanctum')->group(function () {
            Route::get('/me', [AuthController::class, 'me']);
            Route::post('/logout', [AuthController::class, 'logout']);
        });
    });

    // Public / Protected rate calculation throttled by Redis
    Route::get('/rates', RateController::class)->middleware('throttle:rates');

    // Authenticated endpoints protected with Sanctum
    Route::middleware('auth:sanctum')->group(function () {
        // Analytics Dashboard
        Route::get('/dashboard', DashboardController::class);

        // Shipment endpoints
        Route::get('/shipments', [ShipmentController::class, 'index']);
        Route::post('/shipments', [ShipmentController::class, 'store']);
        Route::get('/shipments/{shipment}', [ShipmentController::class, 'show']);

        // Wallet endpoints
        Route::prefix('wallet')->group(function () {
            Route::get('/', [WalletController::class, 'show']);
            Route::post('/recharge', [WalletController::class, 'recharge']);
            Route::post('/verify', [WalletController::class, 'verify']);
        });

        // Admin-only endpoints
        Route::middleware('admin')->prefix('admin')->group(function () {
            Route::get('/sellers', [AdminSellerController::class, 'index']);
        });
    });
});
