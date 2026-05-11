<?php

namespace Tests\Feature;

use App\Domain\Kernel\Services\AuditService;
use App\Domain\Kernel\Services\InventoryService;
use App\Domain\Kernel\Services\ReturnService;
use App\Domain\Kernel\Services\SaleService;
use App\Models\Customer;
use App\Models\InventoryItem;
use App\Models\Product;
use App\Models\Sale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class ReturnServiceTest extends TestCase
{
    use RefreshDatabase;

    private ReturnService $service;
    private SaleService   $saleService;

    protected function setUp(): void
    {
        parent::setUp();
        $inventory         = new InventoryService();
        $audit             = new AuditService();
        $this->saleService = new SaleService($inventory, $audit);
        $this->service     = new ReturnService($inventory, $audit);
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    private function makeProduct(float $price = 100.0): Product
    {
        return Product::query()->create([
            'sku'           => 'RET-' . uniqid(),
            'name'          => 'Return Test Product',
            'product_type'  => 'simple',
            'base_unit'     => 'piece',
            'base_price'    => $price,
            'cost_price'    => 60.0,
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

    private function createPostedSale(Product $product, float $qty = 5.0, array $extra = []): Sale
    {
        $lineTotal = $product->base_price * $qty;

        return $this->saleService->createSale(array_merge([
            'reference'      => 'INV-RET-' . uniqid(),
            'total'          => $lineTotal,
            'amount_paid'    => $lineTotal,
            'payment_method' => 'cash',
            'items'          => [
                [
                    'product_id'  => $product->id,
                    'line_type'   => 'product',
                    'description' => $product->name,
                    'unit'        => 'piece',
                    'quantity'    => $qty,
                    'unit_price'  => (float) $product->base_price,
                    'line_total'  => $lineTotal,
                ],
            ],
        ], $extra));
    }

    // -------------------------------------------------------------------------
    // Happy path
    // -------------------------------------------------------------------------

    public function test_partial_return_restores_stock(): void
    {
        $product = $this->makeProduct();
        $this->seedStock($product, 20.0);

        $sale = $this->createPostedSale($product, 10.0);
        $sale->load('items');

        $itemId = $sale->items->first()->id;

        $this->service->processReturn($sale, [
            'items'         => [$itemId => 3.0],
            'refund_method' => 'cash',
        ]);

        // Started 20, sold 10 = 10 on hand. Returned 3 → should be 13.
        $this->assertDatabaseHas('inventory_items', [
            'product_id'       => $product->id,
            'quantity_on_hand' => 13.0,
        ]);
    }

    public function test_full_return_restores_all_stock(): void
    {
        $product = $this->makeProduct();
        $this->seedStock($product, 20.0);

        $sale = $this->createPostedSale($product, 10.0);
        $sale->load('items');

        $itemId = $sale->items->first()->id;

        $this->service->processReturn($sale, [
            'items'         => [$itemId => 10.0],
            'refund_method' => 'cash',
        ]);

        $this->assertDatabaseHas('inventory_items', [
            'product_id'       => $product->id,
            'quantity_on_hand' => 20.0,
        ]);
    }

    public function test_return_creates_sale_return_and_items(): void
    {
        $product = $this->makeProduct(100.0);
        $this->seedStock($product, 20.0);

        $sale = $this->createPostedSale($product, 5.0);
        $sale->load('items');

        $itemId = $sale->items->first()->id;

        $return = $this->service->processReturn($sale, [
            'items'         => [$itemId => 2.0],
            'refund_method' => 'cash',
            'reason'        => 'Damaged on delivery',
        ]);

        $this->assertDatabaseHas('sale_returns', [
            'sale_id'       => $sale->id,
            'refund_method' => 'cash',
            'total_refund'  => 200.0,
            'reason'        => 'Damaged on delivery',
        ]);

        $this->assertDatabaseHas('sale_return_items', [
            'sale_return_id' => $return->id,
            'sale_item_id'   => $itemId,
            'quantity'       => 2.0,
            'line_total'     => 200.0,
        ]);
    }

    public function test_return_writes_audit_log(): void
    {
        $product = $this->makeProduct();
        $this->seedStock($product, 10.0);

        $sale = $this->createPostedSale($product, 5.0);
        $sale->load('items');

        $itemId = $sale->items->first()->id;

        $this->service->processReturn($sale, [
            'items'         => [$itemId => 1.0],
            'refund_method' => 'cash',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action'      => 'sale.return',
            'entity_type' => 'sale',
            'entity_id'   => $sale->id,
        ]);
    }

    // -------------------------------------------------------------------------
    // account_credit refund
    // -------------------------------------------------------------------------

    public function test_account_credit_creates_ledger_credit_entry(): void
    {
        $customer = Customer::query()->create(['name' => 'Test Customer', 'is_active' => true]);
        $product  = $this->makeProduct(200.0);
        $this->seedStock($product, 20.0);

        $lineTotal = 200.0 * 4.0;
        $sale = $this->saleService->createSale([
            'reference'      => 'INV-CR-' . uniqid(),
            'total'          => $lineTotal,
            'amount_paid'    => 0,
            'payment_method' => 'credit',
            'customer_id'    => $customer->id,
            'items'          => [
                [
                    'product_id'  => $product->id,
                    'line_type'   => 'product',
                    'description' => $product->name,
                    'unit'        => 'piece',
                    'quantity'    => 4.0,
                    'unit_price'  => 200.0,
                    'line_total'  => $lineTotal,
                ],
            ],
        ]);

        $sale->load('items');
        $itemId = $sale->items->first()->id;

        $this->service->processReturn($sale, [
            'items'         => [$itemId => 2.0],
            'refund_method' => 'account_credit',
        ]);

        $this->assertDatabaseHas('customer_ledger_entries', [
            'customer_id' => $customer->id,
            'entry_type'  => 'credit',
            'amount'      => 400.0,
        ]);
    }

    public function test_cash_refund_does_not_create_ledger_entry(): void
    {
        $product = $this->makeProduct();
        $this->seedStock($product, 10.0);

        $sale = $this->createPostedSale($product, 5.0);
        $sale->load('items');

        $itemId = $sale->items->first()->id;

        $this->service->processReturn($sale, [
            'items'         => [$itemId => 1.0],
            'refund_method' => 'cash',
        ]);

        $this->assertDatabaseCount('customer_ledger_entries', 0);
    }

    // -------------------------------------------------------------------------
    // Validation / guard rails
    // -------------------------------------------------------------------------

    public function test_return_qty_exceeding_original_throws(): void
    {
        $product = $this->makeProduct();
        $this->seedStock($product, 10.0);

        $sale = $this->createPostedSale($product, 3.0);
        $sale->load('items');

        $itemId = $sale->items->first()->id;

        $this->expectException(RuntimeException::class);

        $this->service->processReturn($sale, [
            'items'         => [$itemId => 5.0],  // sold only 3
            'refund_method' => 'cash',
        ]);
    }

    public function test_return_qty_exceeding_remaining_after_partial_return_throws(): void
    {
        $product = $this->makeProduct();
        $this->seedStock($product, 10.0);

        $sale = $this->createPostedSale($product, 4.0);
        $sale->load('items');

        $itemId = $sale->items->first()->id;

        // First return: 3 of 4
        $this->service->processReturn($sale, [
            'items'         => [$itemId => 3.0],
            'refund_method' => 'cash',
        ]);

        // Reload so alreadyReturned picks up the first return
        $sale->load('items');

        // Second return: try to return 2 more — only 1 remains
        $this->expectException(RuntimeException::class);

        $this->service->processReturn($sale, [
            'items'         => [$itemId => 2.0],
            'refund_method' => 'cash',
        ]);
    }

    public function test_return_on_void_sale_throws(): void
    {
        $product = $this->makeProduct();
        $this->seedStock($product, 10.0);

        $sale = $this->createPostedSale($product, 2.0);
        $this->saleService->voidSale($sale->id, 'Test void', null);

        $sale->refresh()->load('items');

        $itemId = $sale->items->first()->id;

        $this->expectException(RuntimeException::class);

        $this->service->processReturn($sale, [
            'items'         => [$itemId => 1.0],
            'refund_method' => 'cash',
        ]);
    }

    public function test_empty_items_throws(): void
    {
        $product = $this->makeProduct();
        $this->seedStock($product, 10.0);

        $sale = $this->createPostedSale($product, 2.0);
        $sale->load('items');

        $this->expectException(RuntimeException::class);

        $this->service->processReturn($sale, [
            'items'         => [],
            'refund_method' => 'cash',
        ]);
    }

    // -------------------------------------------------------------------------
    // Inventory movement record
    // -------------------------------------------------------------------------

    public function test_return_writes_inventory_movement(): void
    {
        $product = $this->makeProduct();
        $this->seedStock($product, 10.0);

        $sale = $this->createPostedSale($product, 5.0);
        $sale->load('items');

        $itemId = $sale->items->first()->id;

        $this->service->processReturn($sale, [
            'items'         => [$itemId => 2.0],
            'refund_method' => 'cash',
        ]);

        $this->assertDatabaseHas('inventory_movements', [
            'product_id'    => $product->id,
            'movement_type' => 'return',
            'quantity_delta' => 2.0,
        ]);
    }
}
