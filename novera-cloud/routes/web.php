<?php

declare(strict_types=1);

use App\Cloud\Http\CheckoutController;
use App\Cloud\Http\PortalController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CheckoutController::class, 'landing'])->name('landing');

Route::prefix('checkout')->name('checkout.')->group(function (): void {
    Route::get('/callback/{order}', [CheckoutController::class, 'callback'])->name('callback');
    Route::get('/{plan}', [CheckoutController::class, 'show'])->name('show');
    Route::post('/{plan}', [CheckoutController::class, 'store'])->name('store');
});

Route::prefix('portal')->name('portal.')->group(function (): void {
    Route::get('/', [PortalController::class, 'index'])->name('index');
    Route::get('/register', [PortalController::class, 'showRegister'])->middleware('guest')->name('register.show');
    Route::post('/register', [PortalController::class, 'register'])->middleware(['guest', 'throttle:10,1'])->name('register');
    Route::post('/login', [PortalController::class, 'login'])->middleware('throttle:10,1')->name('login');
    Route::post('/logout', [PortalController::class, 'logout'])->name('logout');
    Route::get('/forgot-password', [PortalController::class, 'showForgotPassword'])->middleware('guest')->name('password.request');
    Route::post('/forgot-password', [PortalController::class, 'sendResetLink'])->middleware(['guest', 'throttle:5,1'])->name('password.email');
    Route::post('/reset-password', [PortalController::class, 'resetPassword'])->middleware(['guest', 'throttle:10,1'])->name('password.update');
    Route::post('/activations/{activation}/deactivate', [PortalController::class, 'deactivateActivation'])
        ->middleware('auth')
        ->name('activations.deactivate');
    Route::get('/releases/{release}/download', [PortalController::class, 'downloadRelease'])
        ->middleware('auth')
        ->name('releases.download');
});

Route::get('/portal/reset-password/{token}', [PortalController::class, 'showResetPassword'])
    ->middleware('guest')
    ->name('password.reset');
