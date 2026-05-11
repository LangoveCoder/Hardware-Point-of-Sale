<?php

use App\Http\Controllers\ConversionsController;
use Illuminate\Support\Facades\Route;

Route::prefix('conversions')->name('conversions.')->group(function (): void {
    Route::get('/', [ConversionsController::class, 'index'])->name('index');
    Route::post('/', [ConversionsController::class, 'store'])->name('store');
});
