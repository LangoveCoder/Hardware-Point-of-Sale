<?php

namespace Database\Seeders;

use App\Models\Bundle;
use App\Models\BundleItem;
use App\Models\Category;
use App\Models\Conversion;
use App\Models\Product;
use Illuminate\Database\Seeder;

/**
 * Seeds one realistic product of each type:
 *   - simple      → WC (toilet)
 *   - measured    → Italian Marble White (sold by sqft, decimal ok)
 *   - convertible → Floor Tile 24x24 (piece / box / sqft)
 *   - bundle      → Luxury Shower Set (shower head + hand shower + diverter + 2× connectors)
 *
 * Also seeds a few extra products used as bundle components.
 */
class ProductsSeeder extends Seeder
{
    public function run(): void
    {
        $categories = Category::query()->pluck('id', 'code');

        // ------------------------------------------------------------------
        // 1. Simple product — WC (toilet)
        // ------------------------------------------------------------------
        Product::query()->updateOrCreate(['sku' => 'HW-SANIT-00001'], [
            'category_id'  => $categories['SANIT'] ?? null,
            'name'         => 'Standard WC (Toilet)',
            'product_type' => 'simple',
            'base_unit'    => 'piece',
            'sale_unit'    => 'piece',
            'base_price'   => 8500.00,
            'cost_price'   => 6000.00,
            'reorder_level' => 5,
            'is_active'    => true,
        ]);

        // ------------------------------------------------------------------
        // 2. Simple product — Basin
        // ------------------------------------------------------------------
        Product::query()->updateOrCreate(['sku' => 'HW-SANIT-00002'], [
            'category_id'  => $categories['SANIT'] ?? null,
            'name'         => 'Pedestal Basin',
            'product_type' => 'simple',
            'base_unit'    => 'piece',
            'sale_unit'    => 'piece',
            'base_price'   => 4200.00,
            'cost_price'   => 3000.00,
            'reorder_level' => 5,
            'is_active'    => true,
        ]);

        // ------------------------------------------------------------------
        // 3. Measured product — Italian Marble White (base unit: sqft)
        //    Sold in exact decimal sqft — no conversions needed.
        // ------------------------------------------------------------------
        Product::query()->updateOrCreate(['sku' => 'HW-MARBLE-00001'], [
            'category_id'  => $categories['MARBLE'] ?? null,
            'name'         => 'Italian Marble White',
            'product_type' => 'measured',
            'base_unit'    => 'sqft',
            'sale_unit'    => 'sqft',
            'base_price'   => 800.00,
            'cost_price'   => 550.00,
            'reorder_level' => 50,
            'is_active'    => true,
        ]);

        // ------------------------------------------------------------------
        // 4. Convertible product — Floor Tile 24×24 inch
        //    Base unit: piece
        //    Conversions:
        //      piece → sqft  (factor 4.0,  rounding: ceil for customer qty)
        //      box   → piece (factor 10.0, rounding: exact)
        // ------------------------------------------------------------------
        /** @var Product $tile */
        $tile = Product::query()->updateOrCreate(['sku' => 'HW-TILE-00001'], [
            'category_id'  => $categories['TILE'] ?? null,
            'name'         => 'Floor Tile 24x24 White',
            'product_type' => 'convertible',
            'base_unit'    => 'piece',
            'sale_unit'    => 'sqft',
            'base_price'   => 150.00,
            'cost_price'   => 100.00,
            'reorder_level' => 100,
            'is_active'    => true,
        ]);

        // piece → sqft: 1 piece = 4 sqft
        Conversion::query()->updateOrCreate(
            ['product_id' => $tile->id, 'from_unit' => 'piece', 'to_unit' => 'sqft'],
            ['factor' => 4.0, 'rounding_mode' => 'exact', 'is_default_sale_unit' => false]
        );

        // sqft → piece: 1 sqft = 0.25 pieces (ceil — always round up for customer)
        Conversion::query()->updateOrCreate(
            ['product_id' => $tile->id, 'from_unit' => 'sqft', 'to_unit' => 'piece'],
            ['factor' => 0.25, 'rounding_mode' => 'ceil', 'is_default_sale_unit' => false]
        );

        // box → piece: 1 box = 10 pieces
        Conversion::query()->updateOrCreate(
            ['product_id' => $tile->id, 'from_unit' => 'box', 'to_unit' => 'piece'],
            ['factor' => 10.0, 'rounding_mode' => 'exact', 'is_default_sale_unit' => true]
        );

        // ------------------------------------------------------------------
        // 5. Another tile variant — Wall Tile 12×18
        // ------------------------------------------------------------------
        /** @var Product $wallTile */
        $wallTile = Product::query()->updateOrCreate(['sku' => 'HW-TILE-00002'], [
            'category_id'  => $categories['TILE'] ?? null,
            'name'         => 'Wall Tile 12x18 Beige',
            'product_type' => 'convertible',
            'base_unit'    => 'piece',
            'sale_unit'    => 'sqft',
            'base_price'   => 95.00,
            'cost_price'   => 65.00,
            'reorder_level' => 80,
            'is_active'    => true,
        ]);

        // 1 piece = 1.5 sqft  (12×18 inches = 1.5 sqft)
        Conversion::query()->updateOrCreate(
            ['product_id' => $wallTile->id, 'from_unit' => 'piece', 'to_unit' => 'sqft'],
            ['factor' => 1.5, 'rounding_mode' => 'exact', 'is_default_sale_unit' => false]
        );
        Conversion::query()->updateOrCreate(
            ['product_id' => $wallTile->id, 'from_unit' => 'sqft', 'to_unit' => 'piece'],
            ['factor' => 0.6667, 'rounding_mode' => 'ceil', 'is_default_sale_unit' => false]
        );
        Conversion::query()->updateOrCreate(
            ['product_id' => $wallTile->id, 'from_unit' => 'box', 'to_unit' => 'piece'],
            ['factor' => 12.0, 'rounding_mode' => 'exact', 'is_default_sale_unit' => true]
        );

        // ------------------------------------------------------------------
        // 6. Bundle components — plumbing items
        // ------------------------------------------------------------------
        /** @var Product $showerHead */
        $showerHead = Product::query()->updateOrCreate(['sku' => 'HW-PLUMB-00001'], [
            'category_id'  => $categories['PLUMB'] ?? null,
            'name'         => 'Shower Head (Chrome)',
            'product_type' => 'simple',
            'base_unit'    => 'piece',
            'sale_unit'    => 'piece',
            'base_price'   => 3500.00,
            'cost_price'   => 2400.00,
            'reorder_level' => 10,
            'is_active'    => true,
        ]);

        /** @var Product $handShower */
        $handShower = Product::query()->updateOrCreate(['sku' => 'HW-PLUMB-00002'], [
            'category_id'  => $categories['PLUMB'] ?? null,
            'name'         => 'Hand Shower with Hose',
            'product_type' => 'simple',
            'base_unit'    => 'piece',
            'sale_unit'    => 'piece',
            'base_price'   => 2800.00,
            'cost_price'   => 1900.00,
            'reorder_level' => 10,
            'is_active'    => true,
        ]);

        /** @var Product $diverter */
        $diverter = Product::query()->updateOrCreate(['sku' => 'HW-PLUMB-00003'], [
            'category_id'  => $categories['PLUMB'] ?? null,
            'name'         => 'Diverter Valve',
            'product_type' => 'simple',
            'base_unit'    => 'piece',
            'sale_unit'    => 'piece',
            'base_price'   => 1800.00,
            'cost_price'   => 1200.00,
            'reorder_level' => 10,
            'is_active'    => true,
        ]);

        /** @var Product $connector */
        $connector = Product::query()->updateOrCreate(['sku' => 'HW-PLUMB-00004'], [
            'category_id'  => $categories['PLUMB'] ?? null,
            'name'         => 'Pipe Connector (1/2 inch)',
            'product_type' => 'simple',
            'base_unit'    => 'piece',
            'sale_unit'    => 'piece',
            'base_price'   => 250.00,
            'cost_price'   => 150.00,
            'reorder_level' => 50,
            'is_active'    => true,
        ]);

        // ------------------------------------------------------------------
        // 7. Bundle — Luxury Shower Set
        //    Components: 1× shower head, 1× hand shower, 1× diverter, 2× connectors
        //    Bundle price: 15,000 PKR (components total: 8,850 PKR)
        // ------------------------------------------------------------------
        /** @var Bundle $bundle */
        $bundle = Bundle::query()->updateOrCreate(['code' => 'SHOWER-LUX-001'], [
            'name'         => 'Luxury Shower Set',
            'bundle_price' => 15000.00,
            'is_active'    => true,
        ]);

        $components = [
            ['product' => $showerHead, 'qty' => 1.0],
            ['product' => $handShower, 'qty' => 1.0],
            ['product' => $diverter,   'qty' => 1.0],
            ['product' => $connector,  'qty' => 2.0],
        ];

        foreach ($components as $comp) {
            BundleItem::query()->updateOrCreate(
                ['bundle_id' => $bundle->id, 'product_id' => $comp['product']->id, 'unit' => 'piece'],
                ['quantity' => $comp['qty']]
            );
        }

        // ------------------------------------------------------------------
        // 8. Paint — sold by litre (measured)
        // ------------------------------------------------------------------
        Product::query()->updateOrCreate(['sku' => 'HW-PAINT-00001'], [
            'category_id'  => $categories['PAINT'] ?? null,
            'name'         => 'Exterior Emulsion Paint (White)',
            'product_type' => 'measured',
            'base_unit'    => 'litre',
            'sale_unit'    => 'litre',
            'base_price'   => 320.00,
            'cost_price'   => 220.00,
            'reorder_level' => 20,
            'is_active'    => true,
        ]);

        // ------------------------------------------------------------------
        // 9. Cement — sold by bag (simple)
        // ------------------------------------------------------------------
        Product::query()->updateOrCreate(['sku' => 'HW-CEMENT-00001'], [
            'category_id'  => $categories['CEMENT'] ?? null,
            'name'         => 'Portland Cement 50kg Bag',
            'product_type' => 'simple',
            'base_unit'    => 'bag',
            'sale_unit'    => 'bag',
            'base_price'   => 1450.00,
            'cost_price'   => 1100.00,
            'reorder_level' => 20,
            'is_active'    => true,
        ]);
    }
}
