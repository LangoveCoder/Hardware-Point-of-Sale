<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Seed groups:
 *
 *   php artisan db:seed                  → full demo dataset (local / UAT)
 *   php artisan db:seed --class=RolesAndUsersSeeder   → roles + users only
 *   php artisan db:seed --class=CategoriesSeeder      → categories only
 *   php artisan db:seed --class=ProductsSeeder        → products + conversions + bundles
 *   php artisan db:seed --class=InventorySeeder       → opening stock
 *   php artisan db:seed --class=SampleTransactionsSeeder → historical sales
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesAndUsersSeeder::class,       // always first — users needed by transactions
            CategoriesSeeder::class,
            ProductsSeeder::class,
            InventorySeeder::class,
            SampleTransactionsSeeder::class,
        ]);
    }
}
