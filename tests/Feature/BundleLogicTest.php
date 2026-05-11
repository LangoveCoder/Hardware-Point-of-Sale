<?php

namespace Tests\Feature;

use App\Domain\Kernel\Services\InventoryService;
use App\Models\Bundle;
use App\Models\BundleItem;
use App\Models\InventoryItem;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BundleLogicTest extends TestCase
{
    use RefreshDatabase;

    private InventoryService $inventory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->inventory = new InventoryService();
    }

    private function makeProduct(string $suffix = ''): Product
    {
        return Product::query()->create([
            'sku'           => 'PROD-' . uniqid() . $suffix,
            'name'          => 'Component ' . $suffix,
            'product_type'  => 'simple',
            'base_unit'     => 'piece',
            'base_price'    => 500.00,
            'cost_price'    => 300.00,
            'reorder_level' => 0,
            'is_active'     => true,
        ]);
    }

    private function seedStock(Product $product, float $qty): void
    {
        InventoryItem::query()->create([
            'product_id'       => $product->id,
            'location_code'    => 'MAIN',
            'quantity_on_hand' => $qty,
            'reorder_level'    => 0,
        ]);
    }

    private function makeBundle(array $components): Bundle
    {
        /** @var Bundle $bundle */
        $bundle = Bundle::query()->create([
            'code'         => 'BDL-' . uniqid(),
            'name'         => 'Test Bundle',
            'bundle_price' => 1000.00,
            'is_active'    => true,
        ]);

        foreach ($components as [$product, $qty]) {
            BundleItem::query()->create([
                'bundle_id'  => $bundle->id,
                'product_id' => $product->id,
                'quantity'   => $qty,
                'unit'       => $product->base_unit,
            ]);
        }

        return $bundle;
    }

    // -------------------------------------------------------------------------
    // Available bundle quantity
    // -------------------------------------------------------------------------

    public function test_available_bundle_qty_is_limited_by_scarcest_component(): void
    {
        $head  = $this->makeProduct('head');
        $valve = $this->makeProduct('valve');
        $pipe  = $this->makeProduct('pipe');

        $this->seedStock($head, 50);
        $this->seedStock($valve, 20);   // scarcest (20 sets possible)
        $this->seedStock($pipe, 100);

        $bundle = $this->makeBundle([[$head, 1], [$valve, 1], [$pipe, 2]]);

        $this->assertSame(20.0, $this->inventory->availableBundleQuantity($bundle->id));
    }

    public function test_available_bundle_qty_accounts_for_components_needed_multiple(): void
    {
        $component = $this->makeProduct();
        $this->seedStock($component, 30);

        // Bundle needs 3 units per set → 30 / 3 = 10 sets
        $bundle = $this->makeBundle([[$component, 3]]);

        $this->assertSame(10.0, $this->inventory->availableBundleQuantity($bundle->id));
    }

    public function test_available_bundle_qty_is_zero_when_one_component_out_of_stock(): void
    {
        $head  = $this->makeProduct('head');
        $valve = $this->makeProduct('valve');

        $this->seedStock($head, 50);
        // valve has no stock

        $bundle = $this->makeBundle([[$head, 1], [$valve, 1]]);

        $this->assertSame(0.0, $this->inventory->availableBundleQuantity($bundle->id));
    }

    public function test_available_bundle_qty_is_zero_for_empty_bundle(): void
    {
        $bundle = Bundle::query()->create([
            'code'         => 'EMPTY-' . uniqid(),
            'name'         => 'Empty Bundle',
            'bundle_price' => 0,
            'is_active'    => true,
        ]);

        $this->assertSame(0.0, $this->inventory->availableBundleQuantity($bundle->id));
    }

    public function test_selling_component_individually_reduces_bundle_availability(): void
    {
        $component = $this->makeProduct();
        $this->seedStock($component, 10);

        $bundle = $this->makeBundle([[$component, 1]]);

        $this->assertSame(10.0, $this->inventory->availableBundleQuantity($bundle->id));

        // Sell 3 units individually.
        $this->inventory->adjustStock($component->id, -3, 'sale', 'Direct sale', null);

        $this->assertSame(7.0, $this->inventory->availableBundleQuantity($bundle->id));
    }
}
