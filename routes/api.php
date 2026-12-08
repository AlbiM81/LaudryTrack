<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CashierAccountController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ServiceController;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

Route::post('/auth/login', [AuthController::class, 'login']);
Route::get('/public/orders/{orderCode}', [OrderController::class, 'track'])
    ->where('orderCode', '[A-Za-z0-9-]+')
    ->middleware('throttle:30,1')
    ->name('public.orders.track');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    Route::middleware('can:access-staff')
        ->prefix('customers')
        ->name('customers.')
        ->controller(CustomerController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{customer}', 'show')->name('show');
            Route::middleware('can:manage-customers')->group(function () {
                Route::post('/', 'store')->name('store');
                Route::match(['put', 'patch'], '/{customer}', 'update')->name('update');
                Route::delete('/{customer}', 'destroy')->name('destroy');
            });
        });

    Route::middleware('can:access-staff')
        ->prefix('services')
        ->name('services.')
        ->controller(ServiceController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::middleware('can:access-owner')->group(function () {
                Route::post('/', 'store')->name('store');
                Route::match(['put', 'patch'], '/{service}', 'update')->name('update');
                Route::delete('/{service}', 'destroy')->name('destroy');
            });
        });

    Route::middleware('can:access-staff')
        ->prefix('orders')
        ->name('orders.')
        ->controller(OrderController::class)
        ->group(function () {
            Route::get('/dashboard', 'dashboard')->name('dashboard');
            Route::get('/payments', 'payments')->name('payments');
            Route::get('/', 'index')->name('index');
            Route::get('/{order}', 'show')->name('show');
            Route::middleware('can:manage-orders')->group(function () {
                Route::post('/', 'store')->name('store');
                Route::match(['put', 'patch'], '/{order}', 'update')->name('update');
                Route::post('/{order}/payment', 'recordPayment')->name('payment');
                Route::patch('/{order}/payment', 'updatePayment')->name('payment.update');
                Route::delete('/{order}', 'destroy')->name('destroy');
            });
        });

    Route::middleware('can:access-owner')
        ->prefix('owner/cashiers')
        ->name('owner.cashiers.')
        ->controller(CashierAccountController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::get('/{cashier}', 'show')->name('show');
            Route::match(['put', 'patch'], '/{cashier}', 'update')->name('update');
            Route::delete('/{cashier}', 'destroy')->name('destroy');
        });

    Route::middleware('can:access-owner')
        ->get('/owner/reports', [OrderController::class, 'report'])
        ->name('owner.reports.data');

    Route::get('/owner/check', function () {
        Gate::authorize('access-owner');

        return response()->json(['message' => 'Akses Pemilik diterima']);
    });

    Route::get('/staff/check', function () {
        Gate::authorize('access-staff');

        return response()->json(['message' => 'Akses Kasir/Pemilik diterima']);
    });
});
