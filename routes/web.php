<?php

use App\Http\Controllers\Mock\MockCourierController;
use App\Http\Controllers\Web\WebAdminController;
use App\Http\Controllers\Web\WebAuthController;
use App\Http\Controllers\Web\WebDashboardController;
use App\Http\Controllers\Web\WebRateController;
use App\Http\Controllers\Web\WebShipmentController;
use App\Http\Controllers\Web\WebWalletController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Public Gateway & Landing Page
Route::get('/', function (Request $request) {
    if (Auth::check()) {
        return redirect()->route('web.dashboard');
    }

    if ($request->wantsJson()) {
        return response()->json([
            'service' => 'ShipDesk Multi-Carrier API',
            'status' => 'operational',
            'version' => '1.0.0',
            'health' => url('/api/health'),
        ]);
    }

    return view('welcome');
});

// Authentication Web Routes
Route::get('/login', [WebAuthController::class, 'showLogin'])->name('login');
Route::post('/login', [WebAuthController::class, 'login'])->name('web.login.submit');
Route::get('/register', [WebAuthController::class, 'showRegister'])->name('web.register');
Route::post('/register', [WebAuthController::class, 'register'])->name('web.register.submit');
Route::post('/logout', [WebAuthController::class, 'logout'])->name('web.logout');
Route::get('/demo-login/{role}', [WebAuthController::class, 'demoLogin'])->name('web.demo-login');

// Protected Web Application Routes (Session Authentication)
Route::middleware('auth')->group(function () {
    // Seller / Admin Dashboard
    Route::get('/dashboard', [WebDashboardController::class, 'index'])->name('web.dashboard');

    // Rate Calculator UI & AJAX
    Route::get('/rates', [WebRateController::class, 'index'])->name('web.rates');
    Route::post('/rates/calculate', [WebRateController::class, 'calculate'])->name('web.rates.calculate');

    // Shipment Management UI
    Route::get('/shipments', [WebShipmentController::class, 'index'])->name('web.shipments.index');
    Route::get('/shipments/create', [WebShipmentController::class, 'create'])->name('web.shipments.create');
    Route::post('/shipments', [WebShipmentController::class, 'store'])->name('web.shipments.store');
    Route::get('/shipments/{shipment}', [WebShipmentController::class, 'show'])->name('web.shipments.show');
    Route::get('/shipments/{shipment}/label', [WebShipmentController::class, 'label'])->name('web.shipments.label');

    // Append-only Wallet & Razorpay Checkout UI
    Route::get('/wallet', [WebWalletController::class, 'index'])->name('web.wallet');
    Route::post('/wallet/recharge', [WebWalletController::class, 'createOrder'])->name('web.wallet.recharge');
    Route::post('/wallet/verify', [WebWalletController::class, 'verifyPayment'])->name('web.wallet.verify');

    // Admin-Only Web Management
    Route::middleware('admin')->prefix('admin')->group(function () {
        Route::get('/sellers', [WebAdminController::class, 'sellers'])->name('web.admin.sellers');
    });
});

// Mock courier endpoints simulating third-party carrier APIs
Route::prefix('mock')->group(function () {
    // Delhivery
    Route::match(['get', 'post'], '/delhivery/rates', [MockCourierController::class, 'delhiveryRates']);
    Route::match(['get', 'post'], '/delhivery/bookings', [MockCourierController::class, 'delhiveryBooking']);

    // Blue Dart
    Route::match(['get', 'post'], '/bluedart/rates', [MockCourierController::class, 'bluedartRates']);
    Route::match(['get', 'post'], '/bluedart/bookings', [MockCourierController::class, 'bluedartBooking']);

    // DTDC
    Route::match(['get', 'post'], '/dtdc/rates', [MockCourierController::class, 'dtdcRates']);
    Route::match(['get', 'post'], '/dtdc/bookings', [MockCourierController::class, 'dtdcBooking']);

    // Backwards-compatible legacy mock aliases
    Route::match(['get', 'post'], '/courier-a/rates', [MockCourierController::class, 'courierARates']);
    Route::match(['get', 'post'], '/courier-a/bookings', [MockCourierController::class, 'courierABooking']);
    Route::match(['get', 'post'], '/courier-b/rates', [MockCourierController::class, 'courierBRates']);
    Route::match(['get', 'post'], '/courier-b/bookings', [MockCourierController::class, 'courierBBooking']);
    Route::match(['get', 'post'], '/courier-c/rates', [MockCourierController::class, 'courierCRates']);
    Route::match(['get', 'post'], '/courier-c/bookings', [MockCourierController::class, 'courierCBooking']);
});
