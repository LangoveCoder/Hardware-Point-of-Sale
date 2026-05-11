<?php

use App\Http\Controllers\PurchasesController;
use Illuminate\Support\Facades\Route;

Route::prefix('purchases')->name('purchases.')->group(function (): void {
    Route::get('/', [PurchasesController::class, 'index'])->name('index');
    Route::get('/create', [PurchasesController::class, 'create'])->name('create');
    Route::post('/', [PurchasesController::class, 'store'])->name('store');

    // Auto-generate a purchase reference (called by the create form).
    Route::get('/reference', [PurchasesController::class, 'generateReference'])->name('reference');

    // Product unit info for purchase entry form.
    Route::get('/products/{product}/units', [PurchasesController::class, 'productUnits'])->name('product-units');

    Route::get('/{purchase}', [PurchasesController::class, 'show'])->name('show');
    Route::post('/{id}/finalize', [PurchasesController::class, 'finalize'])->name('finalize');
});
