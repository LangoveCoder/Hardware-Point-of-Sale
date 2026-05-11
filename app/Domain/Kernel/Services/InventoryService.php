<?php

namespace App\Domain\Kernel\Services;

use App\Domain\Kernel\Contracts\InventoryServiceInterface;
use App\Domain\Kernel\Exceptions\InsufficientStockException;
use App\Models\Bundle;
use App\Models\BundleItem;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Single source of truth for all stock mutations.
 *
 * KERNEL RULE: No code outside this service may directly UPDATE inventory_items.
 * All stock changes MUST go through adjustStock() or deductBundleStock().
 */
class InventoryService implements InventoryServiceInterface
{
    public function getStock(int $productId, string $locationCode = 'MAIN'): float
    {
        $item = InventoryItem::query()
            ->where('product_id', $productId)
            ->where('location_code', $locationCode)
            ->first();

        return $item ? (float) $item->quantity_on_hand : 0.0;
    }

    public function hasStock(int $productId, float $quantity, string $locationCode = 'MAIN'): bool
    {
        return $this->getStock($productId, $locationCode) >= $quantity;
    }

    public function adjustStock(
        int $productId,
        float $deltaQuantity,
        string $movementType,
        string $reason,
        ?int $actorId = null,
        ?Model $source = null,
        string $locationCode = 'MAIN',
        ?float $unitCost = null,
        string $unit = 'base',
    ): InventoryMovement {
        return DB::transaction(function () use (
            $productId, $deltaQuantity, $movementType, $reason,
            $actorId, $source, $locationCode, $unitCost, $unit
        ) {
            // Lock the inventory row for this product + location.
            $item = InventoryItem::query()
                ->where('product_id', $productId)
                ->where('location_code', $locationCode)
                ->lockForUpdate()
                ->first();

            // Auto-create the ledger row if it doesn't exist yet (e.g. first purchase).
            // Use updateOrCreate to handle the race condition where two concurrent requests
            // both find null and attempt to insert simultaneously.
            if (! $item) {
                try {
                    $item = InventoryItem::query()->create([
                        'product_id'       => $productId,
                        'location_code'    => $locationCode,
                        'quantity_on_hand' => 0,
                        'reorder_level'    => 0,
                    ]);
                } catch (\Illuminate\Database\QueryException $e) {
                    // Another concurrent request created the row — fetch it and lock it.
                    $item = InventoryItem::query()
                        ->where('product_id', $productId)
                        ->where('location_code', $locationCode)
                        ->lockForUpdate()
                        ->firstOrFail();
                }
            }

            $before = (float) $item->quantity_on_hand;
            $after  = $before + $deltaQuantity;

            // Guard: never allow stock to go negative.
            if ($after < 0) {
                throw new InsufficientStockException(
                    productId: $productId,
                    requested: abs($deltaQuantity),
                    available: $before,
                );
            }

            // Update the ledger.
            $item->quantity_on_hand = $after;
            $item->save();

            // Write the immutable movement record.
            /** @var InventoryMovement $movement */
            $movement = InventoryMovement::query()->create([
                'product_id'      => $productId,
                'actor_id'        => $actorId,
                'source_type'     => $source ? $source->getMorphClass() : null,
                'source_id'       => $source?->getKey(),
                'movement_type'   => $movementType,
                'location_code'   => $locationCode,
                'quantity_delta'  => $deltaQuantity,
                'quantity_before' => $before,
                'quantity_after'  => $after,
                'unit'            => $unit,
                'unit_cost'       => $unitCost,
                'reason'          => $reason,
            ]);

            return $movement;
        });
    }

    public function availableBundleQuantity(int $bundleId, string $locationCode = 'MAIN'): float
    {
        /** @var Bundle $bundle */
        $bundle = Bundle::query()
            ->with('items')
            ->findOrFail($bundleId);

        if ($bundle->items->isEmpty()) {
            return 0.0;
        }

        $min = PHP_FLOAT_MAX;

        /** @var BundleItem $component */
        foreach ($bundle->items as $component) {
            $required = (float) $component->quantity;

            if ($required <= 0) {
                continue;
            }

            $available = $this->getStock($component->product_id, $locationCode);
            $sets      = floor($available / $required);
            $min       = min($min, $sets);
        }

        return $min === PHP_FLOAT_MAX ? 0.0 : $min;
    }

    public function deductBundleStock(
        int $bundleId,
        float $bundleQuantity,
        ?int $actorId = null,
        ?Model $source = null,
        string $locationCode = 'MAIN',
    ): array {
        return DB::transaction(function () use ($bundleId, $bundleQuantity, $actorId, $source, $locationCode) {
            /** @var Bundle $bundle */
            $bundle = Bundle::query()
                ->with('items.product')
                ->findOrFail($bundleId);

            $movements = [];

            /** @var BundleItem $component */
            foreach ($bundle->items as $component) {
                $deductQty = (float) $component->quantity * $bundleQuantity;

                $movements[] = $this->adjustStock(
                    productId:     $component->product_id,
                    deltaQuantity: -$deductQty,
                    movementType:  'sale',
                    reason:        "Bundle #{$bundleId} sale (qty {$bundleQuantity})",
                    actorId:       $actorId,
                    source:        $source,
                    locationCode:  $locationCode,
                    unit:          $component->unit,
                );
            }

            return $movements;
        });
    }
}
