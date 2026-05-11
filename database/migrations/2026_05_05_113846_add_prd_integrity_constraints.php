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

        $this->addCheck('products', 'products_base_price_non_negative', 'base_price >= 0');
        $this->addCheck('products', 'products_cost_price_non_negative', 'cost_price >= 0');
        $this->addCheck('products', 'products_reorder_level_non_negative', 'reorder_level >= 0');
        $this->addCheck('products', 'products_base_unit_required', 'length(trim(base_unit)) > 0');

        $this->addCheck('product_conversions', 'product_conversions_factor_positive', 'factor > 0');
        $this->addCheck('bundles', 'bundles_bundle_price_non_negative', 'bundle_price >= 0');
        $this->addCheck('bundle_items', 'bundle_items_quantity_positive', 'quantity > 0');

        $this->addCheck('inventory_items', 'inventory_items_quantity_non_negative', 'quantity_on_hand >= 0');
        $this->addCheck('inventory_items', 'inventory_items_reorder_level_non_negative', 'reorder_level >= 0');
        $this->addCheck('inventory_movements', 'inventory_movements_quantity_before_non_negative', 'quantity_before >= 0');
        $this->addCheck('inventory_movements', 'inventory_movements_quantity_after_non_negative', 'quantity_after >= 0');
        $this->addCheck('inventory_movements', 'inventory_movements_unit_cost_non_negative', 'unit_cost IS NULL OR unit_cost >= 0');

        $this->addCheck('sales', 'sales_subtotal_non_negative', 'subtotal >= 0');
        $this->addCheck('sales', 'sales_discount_total_non_negative', 'discount_total >= 0');
        $this->addCheck('sales', 'sales_tax_total_non_negative', 'tax_total >= 0');
        $this->addCheck('sales', 'sales_total_non_negative', 'total >= 0');
        $this->addCheck('sales', 'sales_amount_paid_non_negative', 'amount_paid >= 0');
        $this->addCheck('sales', 'sales_change_due_non_negative', 'change_due >= 0');
        $this->addCheck('sales', 'sales_payment_method_allowed', "payment_method in ('cash')");
        $this->addCheck('sales', 'sales_status_allowed', "status in ('draft', 'posted', 'void')");

        $this->addCheck('sale_items', 'sale_items_quantity_positive', 'quantity > 0');
        $this->addCheck('sale_items', 'sale_items_calculated_quantity_positive_when_present', 'calculated_quantity IS NULL OR calculated_quantity > 0');
        $this->addCheck('sale_items', 'sale_items_unit_price_non_negative', 'unit_price >= 0');
        $this->addCheck('sale_items', 'sale_items_original_unit_price_non_negative', 'original_unit_price IS NULL OR original_unit_price >= 0');
        $this->addCheck('sale_items', 'sale_items_discount_amount_non_negative', 'discount_amount >= 0');
        $this->addCheck('sale_items', 'sale_items_tax_amount_non_negative', 'tax_amount >= 0');
        $this->addCheck('sale_items', 'sale_items_line_total_non_negative', 'line_total >= 0');

        $this->addCheck('price_overrides', 'price_overrides_original_price_non_negative', 'original_price >= 0');
        $this->addCheck('price_overrides', 'price_overrides_override_price_non_negative', 'override_price >= 0');
        $this->addCheck('price_overrides', 'price_overrides_discount_amount_non_negative', 'discount_amount >= 0');
        $this->addCheck('price_overrides', 'price_overrides_discount_percent_non_negative', 'discount_percent >= 0');
        $this->addCheck('price_overrides', 'price_overrides_price_changed', 'original_price <> override_price');

        $this->addCheck('purchases', 'purchases_subtotal_non_negative', 'subtotal >= 0');
        $this->addCheck('purchases', 'purchases_total_non_negative', 'total >= 0');
        $this->addCheck('purchases', 'purchases_amount_paid_non_negative', 'amount_paid >= 0');
        $this->addCheck('purchases', 'purchases_status_allowed', "status in ('draft', 'received', 'cancelled')");
        $this->addCheck('purchases', 'purchases_payment_status_allowed', "payment_status in ('pending', 'paid', 'partial')");

        $this->addCheck('purchase_items', 'purchase_items_quantity_positive', 'quantity > 0');
        $this->addCheck('purchase_items', 'purchase_items_base_quantity_positive', 'base_quantity > 0');
        $this->addCheck('purchase_items', 'purchase_items_unit_cost_non_negative', 'unit_cost >= 0');
        $this->addCheck('purchase_items', 'purchase_items_line_total_non_negative', 'line_total >= 0');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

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
            ['products', 'products_base_price_non_negative'],
            ['products', 'products_cost_price_non_negative'],
            ['products', 'products_reorder_level_non_negative'],
            ['products', 'products_base_unit_required'],
            ['product_conversions', 'product_conversions_factor_positive'],
            ['bundles', 'bundles_bundle_price_non_negative'],
            ['bundle_items', 'bundle_items_quantity_positive'],
            ['inventory_items', 'inventory_items_quantity_non_negative'],
            ['inventory_items', 'inventory_items_reorder_level_non_negative'],
            ['inventory_movements', 'inventory_movements_quantity_before_non_negative'],
            ['inventory_movements', 'inventory_movements_quantity_after_non_negative'],
            ['inventory_movements', 'inventory_movements_unit_cost_non_negative'],
            ['sales', 'sales_subtotal_non_negative'],
            ['sales', 'sales_discount_total_non_negative'],
            ['sales', 'sales_tax_total_non_negative'],
            ['sales', 'sales_total_non_negative'],
            ['sales', 'sales_amount_paid_non_negative'],
            ['sales', 'sales_change_due_non_negative'],
            ['sales', 'sales_payment_method_allowed'],
            ['sales', 'sales_status_allowed'],
            ['sale_items', 'sale_items_quantity_positive'],
            ['sale_items', 'sale_items_calculated_quantity_positive_when_present'],
            ['sale_items', 'sale_items_unit_price_non_negative'],
            ['sale_items', 'sale_items_original_unit_price_non_negative'],
            ['sale_items', 'sale_items_discount_amount_non_negative'],
            ['sale_items', 'sale_items_tax_amount_non_negative'],
            ['sale_items', 'sale_items_line_total_non_negative'],
            ['price_overrides', 'price_overrides_original_price_non_negative'],
            ['price_overrides', 'price_overrides_override_price_non_negative'],
            ['price_overrides', 'price_overrides_discount_amount_non_negative'],
            ['price_overrides', 'price_overrides_discount_percent_non_negative'],
            ['price_overrides', 'price_overrides_price_changed'],
            ['purchases', 'purchases_subtotal_non_negative'],
            ['purchases', 'purchases_total_non_negative'],
            ['purchases', 'purchases_amount_paid_non_negative'],
            ['purchases', 'purchases_status_allowed'],
            ['purchases', 'purchases_payment_status_allowed'],
            ['purchase_items', 'purchase_items_quantity_positive'],
            ['purchase_items', 'purchase_items_base_quantity_positive'],
            ['purchase_items', 'purchase_items_unit_cost_non_negative'],
            ['purchase_items', 'purchase_items_line_total_non_negative'],
        ];
    }
};
