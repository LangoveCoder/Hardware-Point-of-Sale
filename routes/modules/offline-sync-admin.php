<?php

use App\Http\Controllers\OfflineSyncController;
use Illuminate\Support\Facades\Route;

Route::prefix('offline-sync')->name('offline-sync.')->group(function (): void {
    Route::get('/conflicts',                      [OfflineSyncController::class, 'conflicts'])->name('conflicts');
    Route::post('/conflicts/{job}/resolve',       [OfflineSyncController::class, 'resolveConflict'])->name('conflicts.resolve');
});
