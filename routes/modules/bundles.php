<?php

use App\Http\Controllers\BundlesController;
use Illuminate\Support\Facades\Route;

Route::prefix('bundles')->name('bundles.')->group(function (): void {
    Route::middleware('role:admin,manager')->group(function (): void {
        Route::get('/', [BundlesController::class, 'index'])->name('index');
        Route::get('/create', [BundlesController::class, 'create'])->name('create');
        Route::post('/', [BundlesController::class, 'store'])->name('store');
        Route::patch('/{bundle}', [BundlesController::class, 'update'])->name('update');
        Route::delete('/{bundle}', [BundlesController::class, 'destroy'])->name('destroy');
    });

    // POS bundle search — returns JSON with availability.
    Route::get('/search', [BundlesController::class, 'search'])->name('search');

    // Single bundle detail with component breakdown and available sets.
    Route::get('/{bundle}', [BundlesController::class, 'show'])->name('show');
});
