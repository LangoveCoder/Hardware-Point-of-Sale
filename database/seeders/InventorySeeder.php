<?php

namespace Database\Seeders;

use App\Models\InventoryItem;
use App\Models\Product;
use Illuminate\Database\Seeder;

/**
 * Seeds opening stock for all products at the MAIN location.
 */
class InventorySeeder extends Seeder
{
    public function run(): void
    {
        $stock = [
            'HW-SANIT-00001'  => 25.0,    // WC
            'HW-SANIT-00002'  => 30.0,    // Basin
            'HW-MARBLE-00001' => 500.0,   // Italian Marble (sqft)
            'HW-TILE-00001'   => 800.0,   // Floor Tile 24x24 (pieces)
            'HW-TILE-00002'   => 600.0,   // Wall Tile 12x18 (pieces)
            'HW-PLUMB-00001'  => 50.0,    // Shower Head
            'HW-PLUMB-00002'  => 50.0,    // Hand Shower
            'HW-PLUMB-00003'  => 50.0,    // Diverter Valve
            'HW-PLUMB-00004'  => 200.0,   // Pipe Connector
            'HW-PAINT-00001'  => 150.0,   // Paint (litres)
            'HW-CEMENT-00001' => 100.0,   // Cement (bags)
        ];

        foreach ($stock as $sku => $qty) {
            $product = Product::query()->where('sku', $sku)->first();

            if (! $product) {
                continue;
            }

            InventoryItem::query()->updateOrCreate(
                ['product_id' => $product->id, 'location_code' => 'MAIN'],
                ['quantity_on_hand' => $qty, 'reorder_level' => $product->reorder_level]
            );
        }
    }
}
