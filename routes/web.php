<?php

use App\Http\Controllers\Mock\MockCourierController;
use Illuminate\Support\Facades\Route;

Route::get('/', function (\Illuminate\Http\Request $request) {
    if ($request->wantsJson()) {
        return response()->json([
            'service' => 'ShipDesk Multi-Carrier API',
            'status' => 'operational',
            'version' => '1.0.0',
            'documentation' => url('/docs'),
        ]);
    }

    return view('welcome');
});

// Mock courier endpoints simulating third-party carrier APIs
Route::prefix('mock')->group(function () {
    // Courier A
    Route::match(['get', 'post'], '/courier-a/rates', [MockCourierController::class, 'courierARates']);
    Route::match(['get', 'post'], '/courier-a/bookings', [MockCourierController::class, 'courierABooking']);

    // Courier B
    Route::match(['get', 'post'], '/courier-b/rates', [MockCourierController::class, 'courierBRates']);
    Route::match(['get', 'post'], '/courier-b/bookings', [MockCourierController::class, 'courierBBooking']);

    // Courier C
    Route::match(['get', 'post'], '/courier-c/rates', [MockCourierController::class, 'courierCRates']);
    Route::match(['get', 'post'], '/courier-c/bookings', [MockCourierController::class, 'courierCBooking']);
});
