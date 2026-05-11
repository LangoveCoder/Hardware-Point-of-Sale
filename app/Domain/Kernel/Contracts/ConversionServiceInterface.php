<?php

namespace App\Domain\Kernel\Contracts;

use App\Models\Product;

interface ConversionServiceInterface
{
    /**
     * Convert a quantity from one unit to another for the given product.
     *
     * Traverses the product_conversions graph to find a path from $fromUnit
     * to $toUnit and applies the accumulated factor.
     *
     * @throws \App\Domain\Kernel\Exceptions\InvalidUnitException
     */
    public function convert(Product $product, float $quantity, string $fromUnit, string $toUnit): float;

    /**
     * Convert any unit quantity to the product's base unit.
     *
     * @throws \App\Domain\Kernel\Exceptions\InvalidUnitException
     */
    public function toBaseUnit(Product $product, float $quantity, string $fromUnit): float;

    /**
     * Convert a base-unit quantity to the requested display/selling unit.
     *
     * @throws \App\Domain\Kernel\Exceptions\InvalidUnitException
     */
    public function fromBaseUnit(Product $product, float $baseQuantity, string $toUnit): float;

    /**
     * Return all units available for a product (base unit + all conversion units).
     *
     * @return string[]
     */
    public function availableUnits(Product $product): array;

    /**
     * Return true if $unit is a valid unit for the product.
     */
    public function isValidUnit(Product $product, string $unit): bool;

    /**
     * Legacy single-method signature kept for backward compatibility with the
     * existing controller/request wiring.  Resolves the product by SKU.
     *
     * @return array{product_code: string, input_quantity: float, from_unit: string, to_unit: string, output_quantity: float}
     * @throws \App\Domain\Kernel\Exceptions\InvalidUnitException
     */
    public function convertProductQuantity(string $productCode, float $quantity, string $fromUnit, string $toUnit): array;
}
