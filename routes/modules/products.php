<?php

use App\Http\Controllers\ProductsController;
use Illuminate\Support\Facades\Route;

Route::prefix('products')->name('products.')->group(function (): void {
    Route::middleware('role:admin,manager')->group(function (): void {
        Route::get('/', [ProductsController::class, 'index'])->name('index');
        Route::get('/create', [ProductsController::class, 'create'])->name('create');
        Route::post('/', [ProductsController::class, 'store'])->name('store');
        Route::get('/{product}/edit', [ProductsController::class, 'edit'])->name('edit');
        Route::patch('/{product}', [ProductsController::class, 'update'])->name('update');
        Route::delete('/{product}', [ProductsController::class, 'destroy'])->name('destroy');
    });

    // POS product search — returns JSON, used by Alpine cart component.
    Route::get('/search', [ProductsController::class, 'search'])->name('search');

    // Barcode lookup — resolves HW-{CATEGORY}-{ID} or raw barcode string.
    Route::get('/barcode/{barcode}', [ProductsController::class, 'findByBarcode'])->name('barcode');

    // Single product detail with stock + available units (for product card).
    Route::get('/{product}', [ProductsController::class, 'show'])->name('show');

    // Measurement calculator — converts a measurement input to base quantity.
    Route::post('/{product}/calculate', [ProductsController::class, 'calculate'])->name('calculate');
});
