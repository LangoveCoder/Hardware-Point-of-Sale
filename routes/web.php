<?php

use Illuminate\Support\Facades\Route;

// Auth routes (login/logout) — no auth middleware, loaded first.
require __DIR__.'/modules/auth.php';

// Redirect root to dashboard (auth middleware will redirect to login if needed).
Route::redirect('/', '/dashboard');

// All application routes require authentication.
Route::middleware('auth')->group(function (): void {

    // Dashboard & POS — all authenticated roles.
    require __DIR__.'/modules/dashboard.php';
    require __DIR__.'/modules/sales.php';
    require __DIR__.'/modules/products.php';
    require __DIR__.'/modules/bundles.php';

    // Offline sync push/pull — all authenticated roles (used by POS).
    require __DIR__.'/modules/offline-sync.php';

    // Sync conflict management — admin only.
    Route::middleware('role:admin')->group(function (): void {
        require __DIR__.'/modules/offline-sync-admin.php';
    });

    // Product & bundle management — admin and manager only.
    Route::middleware('role:admin,manager')->group(function (): void {
        require __DIR__.'/modules/conversions.php';
    });

    // Inventory & purchases — admin and manager only.
    Route::middleware('role:admin,manager')->group(function (): void {
        require __DIR__.'/modules/inventory.php';
        require __DIR__.'/modules/purchases.php';
    });

    // Reports — admin and manager only.
    Route::middleware('role:admin,manager')->group(function (): void {
        require __DIR__.'/modules/reports.php';
    });

    // Customers — admin and manager only.
    Route::middleware('role:admin,manager')->group(function (): void {
        require __DIR__.'/modules/customers.php';
    });

    // User management + expenses — admin only.
    Route::middleware('role:admin')->group(function (): void {
        require __DIR__.'/modules/users.php';
        require __DIR__.'/modules/expenses.php';
    });
});
