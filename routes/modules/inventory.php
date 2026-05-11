<?php

use App\Http\Controllers\InventoryController;
use Illuminate\Support\Facades\Route;

Route::prefix('inventory')->name('inventory.')->group(function (): void {
    Route::get('/', [InventoryController::class, 'index'])->name('index');
    Route::post('/adjust', [InventoryController::class, 'adjust'])->name('adjust');
    Route::get('/alerts', [InventoryController::class, 'alerts'])->name('alerts');
    Route::get('/products/{product}/movements', [InventoryController::class, 'movements'])->name('movements');
});
