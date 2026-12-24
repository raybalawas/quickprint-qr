<?php

use App\Http\Controllers\Admin\ShopController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Customer\ScanController;
use App\Http\Controllers\PrintController;
use App\Http\Controllers\Shop\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::get('/scan/{shop_uuid}', [ScanController::class, 'show'])->name('scan.show');
Route::post('/scan/{shop_uuid}', [ScanController::class, 'upload'])
    ->middleware('throttle:10,1')
    ->name('scan.upload');

Route::middleware(['auth', 'ensure.shop.active'])->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/qr/download', [DashboardController::class, 'downloadQr'])->name('dashboard.qr');
    Route::get('/dashboard/prints/{token}/{log}/print', [PrintController::class, 'show'])
        ->whereNumber('log')
        ->name('prints.show');
});

Route::middleware(['auth', 'ensure.super.admin'])->prefix('admin')->group(function (): void {
    Route::get('/', [ShopController::class, 'index'])->name('admin.dashboard');
    Route::post('/shops/{shop}/toggle', [ShopController::class, 'toggleStatus'])->name('admin.shops.toggle');
});

Route::middleware('auth')->prefix('api')->group(function (): void {
    Route::get('/prints/{token}', [PrintController::class, 'download'])
        ->where('token', '[A-Za-z0-9]{40}')
        ->name('prints.download');
    Route::post('/prints/{token}/{log}/purge', [PrintController::class, 'purge'])
        ->whereNumber('log')
        ->name('prints.purge');
    Route::post('/prints/{token}/{log}/dismiss', [PrintController::class, 'dismiss'])
        ->whereNumber('log')
        ->name('prints.dismiss');
});
