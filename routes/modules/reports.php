<?php

use App\Http\Controllers\ReportsController;
use Illuminate\Support\Facades\Route;

Route::prefix('reports')->name('reports.')->group(function (): void {
    Route::get('/', [ReportsController::class, 'index'])->name('index');

    // D1 — Core reports.
    Route::get('/sales', [ReportsController::class, 'sales'])->name('sales');
    Route::get('/inventory', [ReportsController::class, 'inventory'])->name('inventory');
    Route::get('/overrides', [ReportsController::class, 'overrides'])->name('overrides');
    Route::get('/damage', [ReportsController::class, 'damage'])->name('damage');
    Route::get('/annual', [ReportsController::class, 'annualSummary'])->name('annual');

    // D2 — Print-friendly versions.
    Route::get('/sales/print', [ReportsController::class, 'salesPrint'])->name('sales.print');
    Route::get('/inventory/print', [ReportsController::class, 'inventoryPrint'])->name('inventory.print');
    Route::get('/sales.csv', [ReportsController::class, 'salesCsv'])->name('sales.csv');
    Route::get('/inventory.csv', [ReportsController::class, 'inventoryCsv'])->name('inventory.csv');
    Route::get('/overrides.csv', [ReportsController::class, 'overridesCsv'])->name('overrides.csv');
    Route::get('/sales.pdf', [ReportsController::class, 'salesPdf'])->name('sales.pdf');
    Route::get('/inventory.pdf', [ReportsController::class, 'inventoryPdf'])->name('inventory.pdf');
    Route::get('/overrides.pdf', [ReportsController::class, 'overridesPdf'])->name('overrides.pdf');
});
