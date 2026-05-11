<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement(
            'alter table sessions
            add constraint sessions_user_id_foreign
            foreign key (user_id) references users(id) on delete set null'
        );

        $this->addCheck('products', 'products_product_type_allowed', "product_type in ('simple', 'measured', 'convertible', 'bundle')");
        $this->addCheck('product_conversions', 'product_conversions_units_distinct', 'from_unit <> to_unit');
        $this->addCheck('product_conversions', 'product_conversions_from_unit_required', 'length(trim(from_unit)) > 0');
        $this->addCheck('product_conversions', 'product_conversions_to_unit_required', 'length(trim(to_unit)) > 0');
        $this->addCheck('bundle_items', 'bundle_items_unit_required', 'length(trim(unit)) > 0');
        $this->addCheck('sale_items', 'sale_items_line_type_allowed', "line_type in ('product', 'bundle', 'component')");
        $this->addCheck('sale_items', 'sale_items_unit_required', 'length(trim(unit)) > 0');
        $this->addCheck(
            'sale_items',
            'sale_items_reference_matches_line_type',
            "(line_type = 'bundle' and bundle_id is not null and product_id is null)
            or (line_type in ('product', 'component') and product_id is not null)"
        );
        $this->addCheck('price_overrides', 'price_overrides_reason_required', 'reason is null or length(trim(reason)) > 0');
        $this->addCheck('purchase_items', 'purchase_items_unit_required', 'length(trim(unit)) > 0');
        $this->addCheck('inventory_movements', 'inventory_movements_unit_required', 'length(trim(unit)) > 0');
        $this->addCheck(
            'inventory_movements',
            'inventory_movements_source_required',
            // source is optional for manual adjustments; when present both fields must be set
            "(source_type is null and source_id is null) or (source_type is not null and source_id is not null)"
        );
        $this->addCheck('offline_sync_jobs', 'offline_sync_jobs_direction_allowed', "direction in ('push', 'pull')");
        $this->addCheck('offline_sync_jobs', 'offline_sync_jobs_client_id_required', 'length(trim(client_id)) > 0');

        DB::statement(
            'create unique index product_conversions_single_default_sale_unit
            on product_conversions (product_id)
            where is_default_sale_unit = true'
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('drop index if exists product_conversions_single_default_sale_unit');
        DB::statement('alter table sessions drop constraint if exists sessions_user_id_foreign');

        foreach ($this->constraints() as [$table, $name]) {
            DB::statement(sprintf('alter table %s drop constraint if exists %s', $table, $name));
        }
    }

    private function addCheck(string $table, string $name, string $expression): void
    {
        DB::statement(sprintf('alter table %s add constraint %s check (%s)', $table, $name, $expression));
    }

    /**
     * @return list<array{0: string, 1: string}>
     */
    private function constraints(): array
    {
        return [
            ['products', 'products_product_type_allowed'],
            ['product_conversions', 'product_conversions_units_distinct'],
            ['product_conversions', 'product_conversions_from_unit_required'],
            ['product_conversions', 'product_conversions_to_unit_required'],
            ['bundle_items', 'bundle_items_unit_required'],
            ['sale_items', 'sale_items_line_type_allowed'],
            ['sale_items', 'sale_items_unit_required'],
            ['sale_items', 'sale_items_reference_matches_line_type'],
            ['price_overrides', 'price_overrides_reason_required'],
            ['purchase_items', 'purchase_items_unit_required'],
            ['inventory_movements', 'inventory_movements_unit_required'],
            ['inventory_movements', 'inventory_movements_source_required'],
            ['offline_sync_jobs', 'offline_sync_jobs_direction_allowed'],
            ['offline_sync_jobs', 'offline_sync_jobs_client_id_required'],
        ];
    }
};
