<?php

use App\Http\Controllers\OfflineSyncController;
use Illuminate\Support\Facades\Route;

Route::prefix('offline-sync')->name('offline-sync.')->group(function (): void {
    Route::post('/push', [OfflineSyncController::class, 'push'])->name('push');
    Route::get('/pull',  [OfflineSyncController::class, 'pull'])->name('pull');
});
