<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

// Guest-only routes (redirect to dashboard if already logged in).
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('auth.login');
    Route::post('/login', [AuthController::class, 'login'])->name('auth.login.submit');
});

// Authenticated logout.
Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('auth.logout');
