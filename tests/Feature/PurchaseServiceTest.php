<?php

namespace Tests\Feature;

use App\Domain\Kernel\Exceptions\SaleValidationException;
use App\Domain\Kernel\Services\AuditService;
use App\Domain\Kernel\Services\InventoryService;
use App\Domain\Kernel\Services\PurchaseService;
use App\Models\InventoryItem;
use App\Models\Product;
use App\Models\Purchase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseServiceTest extends TestCase
{
    use RefreshDatabase;

    private PurchaseService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new PurchaseService(new InventoryService(), new AuditService());
    }

    private function makeProduct(): Product
    {
        return Product::query()->create([
            'sku'           => 'PROD-' . uniqid(),
            'name'          => 'Test Product',
            'product_type'  => 'simple',
            'base_unit'     => 'piece',
            'base_price'    => 150.00,
            'cost_price'    => 100.00,
            'reorder_level' => 0,
            'is_active'     => true,
        ]);
    }

    private function purchasePayload(Product $product, float $qty = 10.0, float $cost = 100.0): array
    {
        $lineTotal = $qty * $cost;

        return [
            'reference'      => 'PO-TEST-' . uniqid(),
            'supplier_name'  => 'Test Supplier',
            'supplier_phone' => '0300-1234567',
            'total'          => $lineTotal,
            'payment_status' => 'pending',
            'items'          => [
                [
                    'product_id'    => $product->id,
                    'unit'          => 'piece',
                    'quantity'      => $qty,
                    'base_quantity' => $qty,
                    'unit_cost'     => $cost,
                    'line_total'    => $lineTotal,
                ],
            ],
        ];
    }

    // -------------------------------------------------------------------------
    // receivePurchase — happy path
    // -------------------------------------------------------------------------

    public function test_receive_purchase_persists_header_and_items(): void
    {
        $product  = $this->makeProduct();
        $purchase = $this->service->receivePurchase($this->purchasePayload($product, 10.0));

        $this->assertInstanceOf(Purchase::class, $purchase);
        $this->assertSame('received', $purchase->status);
        $this->assertDatabaseHas('purchases', ['reference' => $purchase->reference, 'status' => 'received']);
        $this->assertDatabaseHas('purchase_items', ['purchase_id' => $purchase->id, 'product_id' => $product->id]);
    }

    public function test_receive_purchase_increases_stock(): void
    {
        $product = $this->makeProduct();
        $this->service->receivePurchase($this->purchasePayload($product, 25.0));

        $this->assertDatabaseHas('inventory_items', [
            'product_id'       => $product->id,
            'quantity_on_hand' => 25.0,
        ]);
    }

    public function test_receive_purchase_creates_inventory_movement(): void
    {
        $product  = $this->makeProduct();
        $purchase = $this->service->receivePurchase($this->purchasePayload($product, 20.0));

        $this->assertDatabaseHas('inventory_movements', [
            'product_id'     => $product->id,
            'movement_type'  => 'purchase',
            'quantity_delta' => 20.0,
        ]);
    }

    public function test_receive_purchase_writes_audit_log(): void
    {
        $product  = $this->makeProduct();
        $purchase = $this->service->receivePurchase($this->purchasePayload($product));

        $this->assertDatabaseHas('audit_logs', [
            'action'      => 'purchase.received',
            'entity_type' => Purchase::class,
            'entity_id'   => $purchase->id,
        ]);
    }

    public function test_receive_purchase_accumulates_stock_on_multiple_receipts(): void
    {
        $product = $this->makeProduct();
        $this->service->receivePurchase($this->purchasePayload($product, 10.0));
        $this->service->receivePurchase($this->purchasePayload($product, 15.0));

        $this->assertDatabaseHas('inventory_items', [
            'product_id'       => $product->id,
            'quantity_on_hand' => 25.0,
        ]);
    }

    public function test_receive_purchase_is_atomic_on_exception(): void
    {
        // Pass an invalid product_id to trigger a DB error inside the transaction.
        $payload = [
            'reference'     => 'PO-FAIL-001',
            'supplier_name' => 'Supplier',
            'total'         => 100.0,
            'items'         => [
                [
                    'product_id'    => 99999,
                    'unit'          => 'piece',
                    'quantity'      => 5.0,
                    'base_quantity' => 5.0,
                    'unit_cost'     => 20.0,
                    'line_total'    => 100.0,
                ],
            ],
        ];

        try {
            $this->service->receivePurchase($payload);
        } catch (\Throwable) {
            // Expected.
        }

        $this->assertDatabaseMissing('purchases', ['reference' => 'PO-FAIL-001']);
    }

    // -------------------------------------------------------------------------
    // finalizePurchase
    // -------------------------------------------------------------------------

    public function test_finalize_throws_when_purchase_not_draft(): void
    {
        $product  = $this->makeProduct();
        $purchase = $this->service->receivePurchase($this->purchasePayload($product));

        // receivePurchase creates with status = 'received', not draft.
        $this->expectException(SaleValidationException::class);
        $this->service->finalizePurchase($purchase->id);
    }
}
