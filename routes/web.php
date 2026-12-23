<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DiscoveryController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DiscoveryController::class, 'index'])->name('home');
Route::get('/discover', [DiscoveryController::class, 'browse'])->name('discover');
Route::get('/surprise', [DiscoveryController::class, 'surprise'])->name('surprise');
Route::get('/movies/{id}', [DiscoveryController::class, 'show'])->name('movies.show');

Route::middleware('guest')->group(function (): void {
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::view('/register', 'auth.register')->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register.store');
});

Route::middleware('auth')->group(function (): void {
    Route::view('/account', 'account')->name('account');
    Route::view('/admin', 'admin')->can('access-admin')->name('admin');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});
