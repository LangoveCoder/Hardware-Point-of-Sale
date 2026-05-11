<?php

namespace Tests\Feature;

use App\Domain\Kernel\Exceptions\InsufficientStockException;
use App\Domain\Kernel\Exceptions\SaleValidationException;
use App\Domain\Kernel\Services\AuditService;
use App\Domain\Kernel\Services\InventoryService;
use App\Domain\Kernel\Services\SaleService;
use App\Models\Customer;
use App\Models\InventoryItem;
use App\Models\Product;
use App\Models\Role;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaleServiceTest extends TestCase
{
    use RefreshDatabase;

    private SaleService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new SaleService(new InventoryService(), new AuditService());
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    private function makeProduct(): Product
    {
        return Product::query()->create([
            'sku'          => 'PROD-' . uniqid(),
            'name'         => 'Test Product',
            'product_type' => 'simple',
            'base_unit'    => 'piece',
            'base_price'   => 150.00,
            'cost_price'   => 100.00,
            'reorder_level' => 0,
            'is_active'    => true,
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

    private function salePayload(Product $product, float $qty = 2.0): array
    {
        $lineTotal = 150.0 * $qty;

        return [
            'reference'      => 'INV-TEST-' . uniqid(),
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
                    'unit_price'  => 150.0,
                    'line_total'  => $lineTotal,
                ],
            ],
        ];
    }

    // -------------------------------------------------------------------------
    // createSale — happy path
    // -------------------------------------------------------------------------

    public function test_create_sale_persists_sale_and_items(): void
    {
        $product = $this->makeProduct();
        $this->seedStock($product, 50.0);

        $sale = $this->service->createSale($this->salePayload($product, 5.0));

        $this->assertInstanceOf(Sale::class, $sale);
        $this->assertSame('posted', $sale->status);
        $this->assertDatabaseHas('sales', ['reference' => $sale->reference, 'status' => 'posted']);
        $this->assertDatabaseHas('sale_items', ['sale_id' => $sale->id, 'product_id' => $product->id]);
    }

    public function test_create_sale_deducts_inventory(): void
    {
        $product = $this->makeProduct();
        $this->seedStock($product, 50.0);

        $this->service->createSale($this->salePayload($product, 10.0));

        $this->assertDatabaseHas('inventory_items', [
            'product_id'       => $product->id,
            'quantity_on_hand' => 40.0,
        ]);
    }

    public function test_create_sale_writes_inventory_movement(): void
    {
        $product = $this->makeProduct();
        $this->seedStock($product, 50.0);

        $sale = $this->service->createSale($this->salePayload($product, 5.0));

        $this->assertDatabaseHas('inventory_movements', [
            'product_id'    => $product->id,
            'movement_type' => 'sale',
            'quantity_delta' => -5.0,
        ]);
    }

    public function test_create_sale_writes_audit_log(): void
    {
        $product = $this->makeProduct();
        $this->seedStock($product, 50.0);

        $sale = $this->service->createSale($this->salePayload($product));

        $this->assertDatabaseHas('audit_logs', [
            'action'      => 'sale.created',
            'entity_type' => Sale::class,
            'entity_id'   => $sale->id,
        ]);
    }

    // -------------------------------------------------------------------------
    // createSale — validation failures
    // -------------------------------------------------------------------------

    public function test_create_sale_throws_when_reference_missing(): void
    {
        $product = $this->makeProduct();
        $this->seedStock($product, 50.0);

        $payload = $this->salePayload($product);
        unset($payload['reference']);

        $this->expectException(SaleValidationException::class);
        $this->service->createSale($payload);
    }

    public function test_create_sale_throws_when_no_items(): void
    {
        $this->expectException(SaleValidationException::class);

        $this->service->createSale([
            'reference'   => 'INV-EMPTY',
            'total'       => 0.0,
            'items'       => [],
        ]);
    }

    public function test_create_sale_throws_when_insufficient_stock(): void
    {
        $product = $this->makeProduct();
        $this->seedStock($product, 2.0);

        $this->expectException(SaleValidationException::class);

        $this->service->createSale($this->salePayload($product, 10.0));
    }

    public function test_create_sale_is_atomic_on_stock_failure(): void
    {
        $product = $this->makeProduct();
        $this->seedStock($product, 2.0);

        try {
            $this->service->createSale($this->salePayload($product, 10.0));
        } catch (SaleValidationException) {
            // Expected — sale should NOT have been persisted.
        }

        $this->assertDatabaseMissing('sales', ['status' => 'posted']);
    }

    // -------------------------------------------------------------------------
    // validateSale
    // -------------------------------------------------------------------------

    public function test_validate_sale_returns_empty_array_when_valid(): void
    {
        $product = $this->makeProduct();
        $this->seedStock($product, 50.0);

        $errors = $this->service->validateSale($this->salePayload($product));

        $this->assertEmpty($errors);
    }

    public function test_validate_sale_returns_errors_for_insufficient_stock(): void
    {
        $product = $this->makeProduct();
        $this->seedStock($product, 1.0);

        $errors = $this->service->validateSale($this->salePayload($product, 100.0));

        $this->assertNotEmpty($errors);
    }

    public function test_validate_sale_rejects_tampered_totals(): void
    {
        $product = $this->makeProduct();
        $this->seedStock($product, 50.0);

        $payload = $this->salePayload($product, 2.0);
        $payload['total'] = 1.0;

        $errors = $this->service->validateSale($payload);

        $this->assertArrayHasKey('total', $errors);
    }

    public function test_validate_sale_rejects_tampered_line_total(): void
    {
        $product = $this->makeProduct();
        $this->seedStock($product, 50.0);

        $payload = $this->salePayload($product, 2.0);
        $payload['items'][0]['line_total'] = 1.0;

        $errors = $this->service->validateSale($payload);

        $this->assertArrayHasKey('items.0.line_total', $errors);
    }

    // -------------------------------------------------------------------------
    // voidSale
    // -------------------------------------------------------------------------

    public function test_void_sale_marks_sale_as_void(): void
    {
        $product = $this->makeProduct();
        $this->seedStock($product, 50.0);

        $sale = $this->service->createSale($this->salePayload($product, 5.0));
        $voided = $this->service->voidSale($sale->id, 'Customer cancelled');

        $this->assertSame('void', $voided->status);
        $this->assertDatabaseHas('sales', ['id' => $sale->id, 'status' => 'void']);
    }

    public function test_void_sale_restores_inventory(): void
    {
        $product = $this->makeProduct();
        $this->seedStock($product, 50.0);

        $sale = $this->service->createSale($this->salePayload($product, 10.0));

        // After sale: 40 units
        $this->assertSame(40.0, (new InventoryService())->getStock($product->id));

        $this->service->voidSale($sale->id, 'Return');

        // After void: back to 50
        $this->assertSame(50.0, (new InventoryService())->getStock($product->id));
    }

    public function test_void_sale_writes_audit_log(): void
    {
        $product = $this->makeProduct();
        $this->seedStock($product, 50.0);

        $sale = $this->service->createSale($this->salePayload($product));
        $this->service->voidSale($sale->id, 'Test void');

        $this->assertDatabaseHas('audit_logs', [
            'action'      => 'sale.voided',
            'entity_type' => Sale::class,
            'entity_id'   => $sale->id,
        ]);
    }

    public function test_void_sale_throws_when_already_void(): void
    {
        $product = $this->makeProduct();
        $this->seedStock($product, 50.0);

        $sale = $this->service->createSale($this->salePayload($product));
        $this->service->voidSale($sale->id, 'First void');

        $this->expectException(SaleValidationException::class);
        $this->service->voidSale($sale->id, 'Second void attempt');
    }

    // -------------------------------------------------------------------------
    // Price override cap enforcement
    // -------------------------------------------------------------------------

    private function makeUserWithRole(string $roleSlug): User
    {
        $role = Role::query()->firstOrCreate(['slug' => $roleSlug], ['name' => ucfirst($roleSlug)]);
        /** @var User $user */
        $user = User::query()->create([
            'name'      => ucfirst($roleSlug) . ' User',
            'email'     => $roleSlug . '_' . uniqid() . '@test.com',
            'password'  => bcrypt('password'),
            'is_active' => true,
        ]);
        $user->roles()->attach($role);

        return $user;
    }

    private function overridePayload(Product $product, User $actor, float $originalPrice, float $overridePrice, float $qty = 1.0): array
    {
        $lineTotal = $overridePrice * $qty;

        return [
            'reference'      => 'INV-OVR-' . uniqid(),
            'cashier_id'     => $actor->id,
            'total'          => $lineTotal,
            'amount_paid'    => $lineTotal,
            'payment_method' => 'cash',
            'items'          => [
                [
                    'product_id'          => $product->id,
                    'line_type'           => 'product',
                    'description'         => $product->name,
                    'unit'                => 'piece',
                    'quantity'            => $qty,
                    'original_unit_price' => $originalPrice,
                    'unit_price'          => $overridePrice,
                    'line_total'          => $lineTotal,
                ],
            ],
        ];
    }

    public function test_cashier_cannot_exceed_5_percent_override(): void
    {
        $product = $this->makeProduct();
        $this->seedStock($product, 50.0);
        $cashier = $this->makeUserWithRole('cashier');

        // 10% discount — exceeds cashier cap of 5%.
        $this->expectException(SaleValidationException::class);
        $this->service->createSale(
            $this->overridePayload($product, $cashier, 1000.0, 900.0)
        );
    }

    public function test_cashier_can_apply_override_within_5_percent(): void
    {
        $product = $this->makeProduct();
        $this->seedStock($product, 50.0);
        $cashier = $this->makeUserWithRole('cashier');

        // 3% discount — within cashier cap.
        $sale = $this->service->createSale(
            $this->overridePayload($product, $cashier, 1000.0, 970.0)
        );

        $this->assertSame('posted', $sale->status);
        $this->assertDatabaseHas('price_overrides', ['sale_id' => $sale->id]);
    }

    public function test_manager_cannot_exceed_20_percent_override(): void
    {
        $product = $this->makeProduct();
        $this->seedStock($product, 50.0);
        $manager = $this->makeUserWithRole('manager');

        // 25% discount — exceeds manager cap of 20%.
        $this->expectException(SaleValidationException::class);
        $this->service->createSale(
            $this->overridePayload($product, $manager, 1000.0, 750.0)
        );
    }

    public function test_manager_can_apply_override_within_20_percent(): void
    {
        $product = $this->makeProduct();
        $this->seedStock($product, 50.0);
        $manager = $this->makeUserWithRole('manager');

        // 15% discount — within manager cap.
        $sale = $this->service->createSale(
            $this->overridePayload($product, $manager, 1000.0, 850.0)
        );

        $this->assertSame('posted', $sale->status);
    }

    public function test_admin_can_apply_any_override(): void
    {
        $product = $this->makeProduct();
        $this->seedStock($product, 50.0);
        $admin = $this->makeUserWithRole('admin');

        // 80% discount — admin has no cap.
        $sale = $this->service->createSale(
            $this->overridePayload($product, $admin, 1000.0, 200.0)
        );

        $this->assertSame('posted', $sale->status);
    }

    // -------------------------------------------------------------------------
    // Credit sales
    // -------------------------------------------------------------------------

    public function test_credit_sale_persists_customer_id(): void
    {
        $product  = $this->makeProduct();
        $this->seedStock($product, 20.0);
        $customer = Customer::query()->create(['name' => 'Ahmed', 'is_active' => true]);

        $lineTotal = 150.0 * 2.0;
        $sale = $this->service->createSale([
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
                    'quantity'    => 2.0,
                    'unit_price'  => 150.0,
                    'line_total'  => $lineTotal,
                ],
            ],
        ]);

        $this->assertSame($customer->id, $sale->customer_id);
        $this->assertSame('credit', $sale->payment_method);
    }

    public function test_credit_sale_still_deducts_inventory(): void
    {
        $product  = $this->makeProduct();
        $this->seedStock($product, 10.0);
        $customer = Customer::query()->create(['name' => 'Bilal', 'is_active' => true]);

        $lineTotal = 150.0 * 3.0;
        $this->service->createSale([
            'reference'      => 'INV-CR2-' . uniqid(),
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
                    'quantity'    => 3.0,
                    'unit_price'  => 150.0,
                    'line_total'  => $lineTotal,
                ],
            ],
        ]);

        $this->assertDatabaseHas('inventory_items', [
            'product_id'       => $product->id,
            'quantity_on_hand' => 7.0,
        ]);
    }
}
