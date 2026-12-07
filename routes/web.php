<?php

use App\Http\Controllers\OwnerAccountController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');
Route::view('/login', 'auth.login')->name('login');
Route::view('/dashboard', 'dashboard')->name('dashboard');
Route::view('/owner-dashboard', 'owner-dashboard')->name('owner.dashboard');
Route::view('/owner-users', 'owner-dashboard.users')->name('owner.users');
Route::view('/owner-reports', 'owner-dashboard.reports')->name('owner.reports');
Route::view('/orders', 'orders.index')->name('orders.page');
Route::view('/customers', 'customers.index')->name('customers.page');
Route::view('/payments', 'payments.index')->name('payments.page');

Route::get('/register', [OwnerAccountController::class, 'create'])->name('register');
Route::post('/register', [OwnerAccountController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('register.store');

Route::get('/forgot-password', [OwnerAccountController::class, 'requestPasswordReset'])
    ->name('password.request');
Route::post('/forgot-password', [OwnerAccountController::class, 'sendPasswordResetLink'])
    ->middleware('throttle:5,1')
    ->name('password.email');
Route::get('/reset-password/{token}', [OwnerAccountController::class, 'resetForm'])
    ->name('password.reset');
Route::post('/reset-password', [OwnerAccountController::class, 'resetPassword'])
    ->middleware('throttle:5,1')
    ->name('password.update');
