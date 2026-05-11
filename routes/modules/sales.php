<?php

use App\Http\Controllers\SalesController;
use Illuminate\Support\Facades\Route;

Route::prefix('sales')->name('sales.')->group(function (): void {
    Route::get('/', [SalesController::class, 'index'])->name('index');
    Route::post('/', [SalesController::class, 'store'])->name('store');

    // Pre-flight stock validation — called before opening checkout modal.
    Route::post('/validate', [SalesController::class, 'validateCart'])->name('validate');

    // Generate a unique invoice reference before checkout.
    Route::get('/reference', [SalesController::class, 'generateReference'])->name('reference');

    // Receipt data for a completed sale.
    Route::get('/{id}/receipt', [SalesController::class, 'receipt'])->name('receipt');

    // Void a sale — manager and admin only.
    Route::post('/{id}/void', [SalesController::class, 'void'])
        ->middleware('role:admin,manager')
        ->name('void');

    // Partial/full returns — manager and admin only.
    Route::get('/{id}/return', [SalesController::class, 'returnForm'])
        ->middleware('role:admin,manager')
        ->name('return.form');

    Route::post('/{id}/return', [SalesController::class, 'processReturn'])
        ->middleware('role:admin,manager')
        ->name('return');
});
