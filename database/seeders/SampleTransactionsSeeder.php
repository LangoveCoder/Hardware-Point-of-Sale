<?php

namespace Database\Seeders;

use App\Domain\Kernel\Contracts\SaleServiceInterface;
use App\Domain\Kernel\Services\SaleService;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Seeds a handful of historical sales so reports and the dashboard
 * have real data to display.
 *
 * Uses SaleService so inventory movements and audit logs are created
 * correctly — same path as production code.
 */
class SampleTransactionsSeeder extends Seeder
{
    public function run(): void
    {
        /** @var SaleService $service */
        $service = app(SaleServiceInterface::class);

        $cashier = User::query()->where('email', 'cashier@measurepos.test')->first();
        $manager = User::query()->where('email', 'manager@measurepos.test')->first();

        $tile   = Product::query()->where('sku', 'HW-TILE-00001')->first();
        $marble = Product::query()->where('sku', 'HW-MARBLE-00001')->first();
        $wc     = Product::query()->where('sku', 'HW-SANIT-00001')->first();
        $basin  = Product::query()->where('sku', 'HW-SANIT-00002')->first();
        $paint  = Product::query()->where('sku', 'HW-PAINT-00001')->first();
        $cement = Product::query()->where('sku', 'HW-CEMENT-00001')->first();

        if (! $tile || ! $marble || ! $wc) {
            $this->command->warn('Products not found — run ProductsSeeder first.');
            return;
        }

        // ------------------------------------------------------------------
        // Sale 1: Tile sale — 120 sqft (30 pieces), cashier
        // ------------------------------------------------------------------
        $this->createSale($service, [
            'reference'      => 'INV-2026-00001',
            'cashier_id'     => $cashier?->id,
            'customer_name'  => 'Ahmed Khan',
            'total'          => 4500.00,
            'amount_paid'    => 5000.00,
            'change_due'     => 500.00,
            'payment_method' => 'cash',
            'sold_at'        => now()->subDays(6)->toDateTimeString(),
            'items'          => [
                [
                    'product_id'          => $tile->id,
                    'line_type'           => 'product',
                    'description'         => 'Floor Tile 24x24 White',
                    'unit'                => 'piece',
                    'calculated_quantity' => 30.0,   // system calculated from 120 sqft
                    'quantity'            => 30.0,
                    'unit_price'          => 150.00,
                    'line_total'          => 4500.00,
                ],
            ],
        ]);

        // ------------------------------------------------------------------
        // Sale 2: Marble — 13.75 sqft exact decimal
        // ------------------------------------------------------------------
        $this->createSale($service, [
            'reference'      => 'INV-2026-00002',
            'cashier_id'     => $cashier?->id,
            'customer_name'  => 'Fatima Bibi',
            'total'          => 11000.00,
            'amount_paid'    => 11000.00,
            'payment_method' => 'cash',
            'sold_at'        => now()->subDays(5)->toDateTimeString(),
            'items'          => [
                [
                    'product_id'  => $marble->id,
                    'line_type'   => 'product',
                    'description' => 'Italian Marble White',
                    'unit'        => 'sqft',
                    'quantity'    => 13.75,
                    'unit_price'  => 800.00,
                    'line_total'  => 11000.00,
                ],
            ],
        ]);

        // ------------------------------------------------------------------
        // Sale 3: WC + Basin together
        // ------------------------------------------------------------------
        $this->createSale($service, [
            'reference'      => 'INV-2026-00003',
            'cashier_id'     => $manager?->id,
            'customer_name'  => 'Rashid Hardware',
            'total'          => 12700.00,
            'amount_paid'    => 15000.00,
            'change_due'     => 2300.00,
            'payment_method' => 'cash',
            'sold_at'        => now()->subDays(4)->toDateTimeString(),
            'items'          => [
                [
                    'product_id'  => $wc->id,
                    'line_type'   => 'product',
                    'description' => 'Standard WC (Toilet)',
                    'unit'        => 'piece',
                    'quantity'    => 1.0,
                    'unit_price'  => 8500.00,
                    'line_total'  => 8500.00,
                ],
                [
                    'product_id'  => $basin->id,
                    'line_type'   => 'product',
                    'description' => 'Pedestal Basin',
                    'unit'        => 'piece',
                    'quantity'    => 1.0,
                    'unit_price'  => 4200.00,
                    'line_total'  => 4200.00,
                ],
            ],
        ]);

        // ------------------------------------------------------------------
        // Sale 4: Paint — 25 litres, with a price override (manager discount)
        // ------------------------------------------------------------------
        if ($paint) {
            $this->createSale($service, [
                'reference'      => 'INV-2026-00004',
                'cashier_id'     => $manager?->id,
                'customer_name'  => 'Ali Contractor',
                'total'          => 7200.00,   // 25 × 320 = 8000, discounted to 7200
                'amount_paid'    => 7200.00,
                'payment_method' => 'cash',
                'sold_at'        => now()->subDays(3)->toDateTimeString(),
                'items'          => [
                    [
                        'product_id'          => $paint->id,
                        'line_type'           => 'product',
                        'description'         => 'Exterior Emulsion Paint (White)',
                        'unit'                => 'litre',
                        'quantity'            => 25.0,
                        'unit_price'          => 288.00,   // overridden from 320
                        'original_unit_price' => 320.00,
                        'discount_amount'     => 800.00,
                        'line_total'          => 7200.00,
                        'notes'               => 'Bulk discount — contractor',
                    ],
                ],
            ]);
        }

        // ------------------------------------------------------------------
        // Sale 5: Cement — 10 bags, today
        // ------------------------------------------------------------------
        if ($cement) {
            $this->createSale($service, [
                'reference'      => 'INV-2026-00005',
                'cashier_id'     => $cashier?->id,
                'total'          => 14500.00,
                'amount_paid'    => 15000.00,
                'change_due'     => 500.00,
                'payment_method' => 'cash',
                'sold_at'        => now()->toDateTimeString(),
                'items'          => [
                    [
                        'product_id'  => $cement->id,
                        'line_type'   => 'product',
                        'description' => 'Portland Cement 50kg Bag',
                        'unit'        => 'bag',
                        'quantity'    => 10.0,
                        'unit_price'  => 1450.00,
                        'line_total'  => 14500.00,
                    ],
                ],
            ]);
        }
    }

    /** @param array<string, mixed> $payload */
    private function createSale(SaleServiceInterface $service, array $payload): void
    {
        // Skip if reference already exists (idempotent re-seeding).
        if (\App\Models\Sale::query()->where('reference', $payload['reference'])->exists()) {
            return;
        }

        try {
            $service->createSale($payload);
        } catch (\Throwable $e) {
            $this->command->warn("Skipped sale {$payload['reference']}: {$e->getMessage()}");
        }
    }
}
