<?php

use App\Http\Controllers\CustomerController;
use Illuminate\Support\Facades\Route;

Route::prefix('customers')->name('customers.')->group(function (): void {
    Route::get('/search', [CustomerController::class, 'search'])->name('search');
    Route::get('/', [CustomerController::class, 'index'])->name('index');
    Route::get('/create', [CustomerController::class, 'create'])->name('create');
    Route::post('/', [CustomerController::class, 'store'])->name('store');
    Route::get('/{id}', [CustomerController::class, 'show'])->name('show');
    Route::put('/{id}', [CustomerController::class, 'update'])->name('update');
    Route::post('/{id}/payment', [CustomerController::class, 'recordPayment'])->name('payment');
});
