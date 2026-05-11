<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Migration smoke tests — A2 rollback-safe migration strategy.
 *
 * Verifies that:
 *  1. All expected tables are created after migrate.
 *  2. All tables have the critical columns the application depends on.
 *  3. migrate:rollback (one batch) leaves the schema in a consistent state.
 *
 * Note: CHECK constraints are PostgreSQL-only and are skipped on SQLite (the
 * test driver). The constraint migrations guard themselves with a driver check,
 * so they run cleanly on SQLite without errors.
 */
class MigrationSmokeTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------------------------------------------------------
    // Table existence
    // -------------------------------------------------------------------------

    #[\PHPUnit\Framework\Attributes\DataProvider('coreTableProvider')]
    public function test_core_tables_exist_after_migration(string $table): void
    {
        $this->assertTrue(
            Schema::hasTable($table),
            "Expected table [{$table}] to exist after migration."
        );
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function coreTableProvider(): array
    {
        return [
            'users'                => ['users'],
            'sessions'             => ['sessions'],
            'cache'                => ['cache'],
            'jobs'                 => ['jobs'],
            'categories'           => ['categories'],
            'products'             => ['products'],
            'product_conversions'  => ['product_conversions'],
            'bundles'              => ['bundles'],
            'bundle_items'         => ['bundle_items'],
            'inventory_items'      => ['inventory_items'],
            'inventory_movements'  => ['inventory_movements'],
            'sales'                => ['sales'],
            'sale_items'           => ['sale_items'],
            'price_overrides'      => ['price_overrides'],
            'purchases'            => ['purchases'],
            'purchase_items'       => ['purchase_items'],
            'audit_logs'              => ['audit_logs'],
            'offline_sync_jobs'       => ['offline_sync_jobs'],
            'roles'                   => ['roles'],
            'role_user'               => ['role_user'],
            'customers'               => ['customers'],
            'customer_ledger_entries' => ['customer_ledger_entries'],
            'expense_entries'         => ['expense_entries'],
            'sale_returns'            => ['sale_returns'],
            'sale_return_items'       => ['sale_return_items'],
        ];
    }

    // -------------------------------------------------------------------------
    // Critical column presence
    // -------------------------------------------------------------------------

    public function test_products_table_has_required_columns(): void
    {
        $required = ['id', 'sku', 'name', 'product_type', 'base_unit', 'base_price', 'cost_price', 'reorder_level', 'is_active'];

        foreach ($required as $column) {
            $this->assertTrue(
                Schema::hasColumn('products', $column),
                "products.{$column} is missing."
            );
        }
    }

    public function test_product_conversions_table_has_required_columns(): void
    {
        $required = ['id', 'product_id', 'from_unit', 'to_unit', 'factor', 'rounding_mode', 'is_default_sale_unit'];

        foreach ($required as $column) {
            $this->assertTrue(
                Schema::hasColumn('product_conversions', $column),
                "product_conversions.{$column} is missing."
            );
        }
    }

    public function test_inventory_items_table_has_required_columns(): void
    {
        $required = ['id', 'product_id', 'location_code', 'quantity_on_hand', 'reorder_level'];

        foreach ($required as $column) {
            $this->assertTrue(
                Schema::hasColumn('inventory_items', $column),
                "inventory_items.{$column} is missing."
            );
        }
    }

    public function test_inventory_movements_table_has_required_columns(): void
    {
        $required = [
            'id', 'product_id', 'actor_id', 'source_type', 'source_id',
            'movement_type', 'location_code', 'quantity_delta',
            'quantity_before', 'quantity_after', 'unit',
        ];

        foreach ($required as $column) {
            $this->assertTrue(
                Schema::hasColumn('inventory_movements', $column),
                "inventory_movements.{$column} is missing."
            );
        }
    }

    public function test_sales_table_has_required_columns(): void
    {
        $required = [
            'id', 'reference', 'cashier_id', 'subtotal', 'discount_total',
            'tax_total', 'total', 'amount_paid', 'change_due',
            'payment_method', 'status', 'synced', 'sold_at',
        ];

        foreach ($required as $column) {
            $this->assertTrue(
                Schema::hasColumn('sales', $column),
                "sales.{$column} is missing."
            );
        }
    }

    public function test_sale_items_table_has_required_columns(): void
    {
        $required = [
            'id', 'sale_id', 'product_id', 'bundle_id', 'line_type',
            'unit', 'calculated_quantity', 'quantity',
            'unit_price', 'original_unit_price', 'discount_amount',
            'tax_amount', 'line_total',
        ];

        foreach ($required as $column) {
            $this->assertTrue(
                Schema::hasColumn('sale_items', $column),
                "sale_items.{$column} is missing."
            );
        }
    }

    public function test_price_overrides_table_has_required_columns(): void
    {
        $required = [
            'id', 'sale_id', 'sale_item_id', 'actor_id',
            'original_price', 'override_price',
            'discount_amount', 'discount_percent',
            'reason', 'overridden_at',
        ];

        foreach ($required as $column) {
            $this->assertTrue(
                Schema::hasColumn('price_overrides', $column),
                "price_overrides.{$column} is missing."
            );
        }
    }

    public function test_purchases_table_has_required_columns(): void
    {
        $required = [
            'id', 'reference', 'supplier_name', 'created_by',
            'subtotal', 'total', 'amount_paid',
            'status', 'payment_status', 'received_at',
        ];

        foreach ($required as $column) {
            $this->assertTrue(
                Schema::hasColumn('purchases', $column),
                "purchases.{$column} is missing."
            );
        }
    }

    public function test_purchase_items_table_has_required_columns(): void
    {
        $required = ['id', 'purchase_id', 'product_id', 'unit', 'quantity', 'base_quantity', 'unit_cost', 'line_total'];

        foreach ($required as $column) {
            $this->assertTrue(
                Schema::hasColumn('purchase_items', $column),
                "purchase_items.{$column} is missing."
            );
        }
    }

    public function test_audit_logs_table_has_required_columns(): void
    {
        $required = ['id', 'actor_id', 'action', 'entity_type', 'entity_id', 'ip_address', 'user_agent', 'meta'];

        foreach ($required as $column) {
            $this->assertTrue(
                Schema::hasColumn('audit_logs', $column),
                "audit_logs.{$column} is missing."
            );
        }
    }

    public function test_offline_sync_jobs_table_has_required_columns(): void
    {
        $required = ['id', 'client_id', 'direction', 'payload', 'synced_at'];

        foreach ($required as $column) {
            $this->assertTrue(
                Schema::hasColumn('offline_sync_jobs', $column),
                "offline_sync_jobs.{$column} is missing."
            );
        }
    }

    public function test_roles_and_role_user_tables_have_required_columns(): void
    {
        foreach (['id', 'name', 'slug'] as $column) {
            $this->assertTrue(Schema::hasColumn('roles', $column), "roles.{$column} is missing.");
        }

        foreach (['id', 'role_id', 'user_id'] as $column) {
            $this->assertTrue(Schema::hasColumn('role_user', $column), "role_user.{$column} is missing.");
        }
    }

    // -------------------------------------------------------------------------
    // Rollback safety
    // -------------------------------------------------------------------------

    public function test_migrations_can_be_rolled_back_and_re_run_cleanly(): void
    {
        // All tables should exist at this point (RefreshDatabase ran migrate).
        $this->assertTrue(Schema::hasTable('products'));
        $this->assertTrue(Schema::hasTable('sales'));

        // Roll back all batches.
        $this->artisan('migrate:rollback', ['--force' => true])->assertSuccessful();

        // After rollback the application tables should be gone.
        // (Laravel's own framework tables from batch 0 may remain — that's fine.)
        $this->assertFalse(Schema::hasTable('products'), 'products should not exist after rollback.');
        $this->assertFalse(Schema::hasTable('sales'), 'sales should not exist after rollback.');
        $this->assertFalse(Schema::hasTable('inventory_movements'), 'inventory_movements should not exist after rollback.');

        // Re-run migrations — must succeed without errors.
        $this->artisan('migrate', ['--force' => true])->assertSuccessful();

        // Tables should be back.
        $this->assertTrue(Schema::hasTable('products'), 'products should exist after re-migration.');
        $this->assertTrue(Schema::hasTable('sales'), 'sales should exist after re-migration.');
    }

    // -------------------------------------------------------------------------
    // Unique constraint sanity (SQLite-compatible)
    // -------------------------------------------------------------------------

    public function test_products_sku_is_unique(): void
    {
        DB::table('products')->insert([
            'sku'          => 'TEST-001',
            'name'         => 'Test Product',
            'product_type' => 'simple',
            'base_unit'    => 'piece',
            'base_price'   => 100.00,
            'cost_price'   => 80.00,
            'reorder_level' => 0,
            'is_active'    => true,
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);

        $this->expectException(\Illuminate\Database\QueryException::class);

        DB::table('products')->insert([
            'sku'          => 'TEST-001', // duplicate
            'name'         => 'Duplicate SKU',
            'product_type' => 'simple',
            'base_unit'    => 'piece',
            'base_price'   => 50.00,
            'cost_price'   => 40.00,
            'reorder_level' => 0,
            'is_active'    => true,
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);
    }

    public function test_sales_reference_is_unique(): void
    {
        DB::table('sales')->insert([
            'reference'      => 'INV-2026-00001',
            'subtotal'       => 1000.00,
            'discount_total' => 0,
            'tax_total'      => 0,
            'total'          => 1000.00,
            'amount_paid'    => 1000.00,
            'change_due'     => 0,
            'payment_method' => 'cash',
            'status'         => 'posted',
            'synced'         => true,
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);

        $this->expectException(\Illuminate\Database\QueryException::class);

        DB::table('sales')->insert([
            'reference'      => 'INV-2026-00001', // duplicate
            'subtotal'       => 500.00,
            'discount_total' => 0,
            'tax_total'      => 0,
            'total'          => 500.00,
            'amount_paid'    => 500.00,
            'change_due'     => 0,
            'payment_method' => 'cash',
            'status'         => 'posted',
            'synced'         => true,
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);
    }

    public function test_roles_slug_is_unique(): void
    {
        DB::table('roles')->insert(['name' => 'Admin', 'slug' => 'admin', 'created_at' => now(), 'updated_at' => now()]);

        $this->expectException(\Illuminate\Database\QueryException::class);

        DB::table('roles')->insert(['name' => 'Admin Duplicate', 'slug' => 'admin', 'created_at' => now(), 'updated_at' => now()]);
    }
}
