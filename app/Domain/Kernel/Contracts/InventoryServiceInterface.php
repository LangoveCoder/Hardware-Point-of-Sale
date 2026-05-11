<?php

namespace App\Domain\Kernel\Contracts;

use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use Illuminate\Database\Eloquent\Model;

interface InventoryServiceInterface
{
    /**
     * Return the current quantity on hand for a product at a location.
     */
    public function getStock(int $productId, string $locationCode = 'MAIN'): float;

    /**
     * Return true if the product has at least $quantity units available.
     */
    public function hasStock(int $productId, float $quantity, string $locationCode = 'MAIN'): bool;

    /**
     * Apply a signed delta to the stock ledger and write an inventory_movement row.
     *
     * Positive delta = stock in (purchase, return).
     * Negative delta = stock out (sale, damage, adjustment).
     *
     * @param  Model|null  $source  Polymorphic source model (Sale, Purchase, etc.)
     * @throws \App\Domain\Kernel\Exceptions\InsufficientStockException  when delta would push stock negative
     * @throws \Illuminate\Database\QueryException                        on DB failure
     */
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
    ): InventoryMovement;

    /**
     * Compute how many complete units of a bundle can be assembled from
     * current component stock.
     *
     * Returns floor(min(component_stock / required_qty)) across all components.
     */
    public function availableBundleQuantity(int $bundleId, string $locationCode = 'MAIN'): float;

    /**
     * Deduct stock for every component of a bundle in a single transaction.
     *
     * @return InventoryMovement[]
     * @throws \App\Domain\Kernel\Exceptions\InsufficientStockException
     */
    public function deductBundleStock(
        int $bundleId,
        float $bundleQuantity,
        ?int $actorId = null,
        ?Model $source = null,
        string $locationCode = 'MAIN',
    ): array;
}
