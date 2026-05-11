<?php

namespace Tests\Feature;

use App\Domain\Kernel\Exceptions\InsufficientStockException;
use App\Domain\Kernel\Services\InventoryService;
use App\Models\Bundle;
use App\Models\BundleItem;
use App\Models\InventoryItem;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryServiceTest extends TestCase
{
    use RefreshDatabase;

    private InventoryService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new InventoryService();
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    private function makeProduct(): Product
    {
        return Product::query()->create([
            'sku'          => 'TEST-' . uniqid(),
            'name'         => 'Test Product',
            'product_type' => 'simple',
            'base_unit'    => 'piece',
            'base_price'   => 100.00,
            'cost_price'   => 80.00,
            'reorder_level' => 0,
            'is_active'    => true,
        ]);
    }

    private function seedStock(Product $product, float $qty, string $location = 'MAIN'): InventoryItem
    {
        return InventoryItem::query()->create([
            'product_id'       => $product->id,
            'location_code'    => $location,
            'quantity_on_hand' => $qty,
            'reorder_level'    => 0,
        ]);
    }

    // -------------------------------------------------------------------------
    // getStock / hasStock
    // -------------------------------------------------------------------------

    public function test_get_stock_returns_zero_when_no_ledger_row(): void
    {
        $product = $this->makeProduct();
        $this->assertSame(0.0, $this->service->getStock($product->id));
    }

    public function test_get_stock_returns_current_quantity(): void
    {
        $product = $this->makeProduct();
        $this->seedStock($product, 50.0);

        $this->assertSame(50.0, $this->service->getStock($product->id));
    }

    public function test_has_stock_returns_true_when_sufficient(): void
    {
        $product = $this->makeProduct();
        $this->seedStock($product, 100.0);

        $this->assertTrue($this->service->hasStock($product->id, 100.0));
    }

    public function test_has_stock_returns_false_when_insufficient(): void
    {
        $product = $this->makeProduct();
        $this->seedStock($product, 5.0);

        $this->assertFalse($this->service->hasStock($product->id, 10.0));
    }

    // -------------------------------------------------------------------------
    // adjustStock — positive delta (stock in)
    // -------------------------------------------------------------------------

    public function test_adjust_stock_creates_ledger_row_on_first_purchase(): void
    {
        $product = $this->makeProduct();

        $movement = $this->service->adjustStock(
            productId:     $product->id,
            deltaQuantity: 100.0,
            movementType:  'purchase',
            reason:        'Initial stock',
        );

        $this->assertSame(100.0, $this->service->getStock($product->id));
        $this->assertSame(0.0, (float) $movement->quantity_before);
        $this->assertSame(100.0, (float) $movement->quantity_after);
        $this->assertSame(100.0, (float) $movement->quantity_delta);
    }

    public function test_adjust_stock_increments_existing_stock(): void
    {
        $product = $this->makeProduct();
        $this->seedStock($product, 50.0);

        $this->service->adjustStock($product->id, 25.0, 'purchase', 'Restock');

        $this->assertSame(75.0, $this->service->getStock($product->id));
    }

    // -------------------------------------------------------------------------
    // adjustStock — negative delta (stock out)
    // -------------------------------------------------------------------------

    public function test_adjust_stock_decrements_stock(): void
    {
        $product = $this->makeProduct();
        $this->seedStock($product, 100.0);

        $movement = $this->service->adjustStock($product->id, -30.0, 'sale', 'Sale INV-001');

        $this->assertSame(70.0, $this->service->getStock($product->id));
        $this->assertSame(100.0, (float) $movement->quantity_before);
        $this->assertSame(70.0, (float) $movement->quantity_after);
    }

    public function test_adjust_stock_throws_when_stock_would_go_negative(): void
    {
        $product = $this->makeProduct();
        $this->seedStock($product, 10.0);

        $this->expectException(InsufficientStockException::class);

        $this->service->adjustStock($product->id, -20.0, 'sale', 'Oversell attempt');
    }

    public function test_insufficient_stock_exception_carries_product_id_and_quantities(): void
    {
        $product = $this->makeProduct();
        $this->seedStock($product, 5.0);

        try {
            $this->service->adjustStock($product->id, -10.0, 'sale', 'Test');
            $this->fail('Expected InsufficientStockException.');
        } catch (InsufficientStockException $e) {
            $this->assertSame($product->id, $e->productId);
            $this->assertSame(10.0, $e->requested);
            $this->assertSame(5.0, $e->available);
        }
    }

    public function test_adjust_stock_writes_movement_record(): void
    {
        $product = $this->makeProduct();
        $this->seedStock($product, 50.0);

        $movement = $this->service->adjustStock(
            productId:     $product->id,
            deltaQuantity: -10.0,
            movementType:  'adjustment',
            reason:        'Damage',
            actorId:       null,
        );

        $this->assertDatabaseHas('inventory_movements', [
            'product_id'      => $product->id,
            'movement_type'   => 'adjustment',
            'quantity_before' => 50.0,
            'quantity_after'  => 40.0,
        ]);

        $this->assertSame('adjustment', $movement->movement_type);
    }

    // -------------------------------------------------------------------------
    // Bundle availability
    // -------------------------------------------------------------------------

    public function test_available_bundle_quantity_is_min_of_components(): void
    {
        $head  = $this->makeProduct();
        $valve = $this->makeProduct();
        $pipe  = $this->makeProduct();

        $this->seedStock($head, 50.0);
        $this->seedStock($valve, 20.0);
        $this->seedStock($pipe, 100.0);

        /** @var Bundle $bundle */
        $bundle = Bundle::query()->create([
            'code'         => 'SHOWER-SET',
            'name'         => 'Shower Set',
            'bundle_price' => 15000.00,
            'is_active'    => true,
        ]);

        BundleItem::query()->create(['bundle_id' => $bundle->id, 'product_id' => $head->id,  'quantity' => 1, 'unit' => 'piece']);
        BundleItem::query()->create(['bundle_id' => $bundle->id, 'product_id' => $valve->id, 'quantity' => 1, 'unit' => 'piece']);
        BundleItem::query()->create(['bundle_id' => $bundle->id, 'product_id' => $pipe->id,  'quantity' => 2, 'unit' => 'piece']);

        // min(50/1, 20/1, 100/2) = min(50, 20, 50) = 20
        $this->assertSame(20.0, $this->service->availableBundleQuantity($bundle->id));
    }

    public function test_deduct_bundle_stock_reduces_all_components(): void
    {
        $head  = $this->makeProduct();
        $valve = $this->makeProduct();

        $this->seedStock($head, 10.0);
        $this->seedStock($valve, 10.0);

        /** @var Bundle $bundle */
        $bundle = Bundle::query()->create([
            'code'         => 'BUNDLE-X',
            'name'         => 'Bundle X',
            'bundle_price' => 5000.00,
            'is_active'    => true,
        ]);

        BundleItem::query()->create(['bundle_id' => $bundle->id, 'product_id' => $head->id,  'quantity' => 1, 'unit' => 'piece']);
        BundleItem::query()->create(['bundle_id' => $bundle->id, 'product_id' => $valve->id, 'quantity' => 2, 'unit' => 'piece']);

        $this->service->deductBundleStock($bundle->id, 2.0);

        // head: 10 - (1×2) = 8
        $this->assertSame(8.0, $this->service->getStock($head->id));
        // valve: 10 - (2×2) = 6
        $this->assertSame(6.0, $this->service->getStock($valve->id));
    }
}
