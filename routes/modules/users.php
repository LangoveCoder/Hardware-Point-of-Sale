<?php

use App\Http\Controllers\AuditController;
use App\Http\Controllers\UsersController;
use Illuminate\Support\Facades\Route;

Route::prefix('users')->name('users.')->group(function (): void {
    Route::get('/', [UsersController::class, 'index'])->name('index');
    Route::get('/create', [UsersController::class, 'create'])->name('create');
    Route::post('/', [UsersController::class, 'store'])->name('store');
    Route::get('/audit', [UsersController::class, 'auditTrail'])->name('audit');
    Route::get('/{user}/edit', [UsersController::class, 'edit'])->name('edit');
    Route::put('/{user}', [UsersController::class, 'update'])->name('update');
    Route::post('/{user}/toggle-active', [UsersController::class, 'toggleActive'])->name('toggle-active');
});

// Audit trail browsing (Phase E) — admin only.
Route::prefix('audit')->name('audit.')->group(function (): void {
    Route::get('/', [AuditController::class, 'index'])->name('index');
    Route::get('/{auditLog}', [AuditController::class, 'show'])->name('show');
});
