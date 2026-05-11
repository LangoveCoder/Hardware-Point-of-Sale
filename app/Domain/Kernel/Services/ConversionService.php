<?php

namespace App\Domain\Kernel\Services;

use App\Domain\Kernel\Contracts\ConversionServiceInterface;
use App\Domain\Kernel\Exceptions\InvalidUnitException;
use App\Models\Conversion;
use App\Models\Product;

/**
 * Resolves unit conversions for a product using the product_conversions table.
 *
 * Conversion graph traversal
 * --------------------------
 * Each row in product_conversions defines a directed edge:
 *   from_unit --[factor]--> to_unit
 *
 * To convert A → C when only A→B and B→C exist, the service builds a
 * bidirectional adjacency map (B→A with factor 1/factor is also valid) and
 * does a BFS to find the shortest path, then multiplies the accumulated factor.
 *
 * Rounding
 * --------
 * The rounding_mode column on each conversion row controls how the result is
 * rounded when converting TO that unit:
 *   - 'ceil'  → always round up   (PRD: customer quantities round up)
 *   - 'floor' → always round down
 *   - 'round' → standard rounding
 *   - 'exact' → no rounding (default, for base-unit deductions)
 *
 * The rounding mode of the LAST edge in the path is applied to the final result.
 */
class ConversionService implements ConversionServiceInterface
{
    public function convert(Product $product, float $quantity, string $fromUnit, string $toUnit): float
    {
        if ($fromUnit === $toUnit) {
            return $quantity;
        }

        [$factor, $roundingMode] = $this->resolveFactor($product, $fromUnit, $toUnit);

        $result = $quantity * $factor;

        return $this->applyRounding($result, $roundingMode);
    }

    public function toBaseUnit(Product $product, float $quantity, string $fromUnit): float
    {
        return $this->convert($product, $quantity, $fromUnit, $product->base_unit);
    }

    public function fromBaseUnit(Product $product, float $baseQuantity, string $toUnit): float
    {
        return $this->convert($product, $baseQuantity, $product->base_unit, $toUnit);
    }

    public function availableUnits(Product $product): array
    {
        $units = [$product->base_unit];

        /** @var Conversion $row */
        foreach ($product->conversions as $row) {
            $units[] = $row->from_unit;
            $units[] = $row->to_unit;
        }

        return array_values(array_unique($units));
    }

    public function isValidUnit(Product $product, string $unit): bool
    {
        return in_array($unit, $this->availableUnits($product), true);
    }

    public function convertProductQuantity(string $productCode, float $quantity, string $fromUnit, string $toUnit): array
    {
        $product = Product::query()
            ->where('sku', $productCode)
            ->with('conversions')
            ->firstOrFail();

        $outputQuantity = $this->convert($product, $quantity, $fromUnit, $toUnit);

        return [
            'product_code'    => $productCode,
            'input_quantity'  => $quantity,
            'from_unit'       => $fromUnit,
            'to_unit'         => $toUnit,
            'output_quantity' => $outputQuantity,
        ];
    }

    // -------------------------------------------------------------------------
    // Internal helpers
    // -------------------------------------------------------------------------

    /**
     * Build a bidirectional adjacency map from the product's conversion rows.
     *
     * @return array<string, array<string, array{factor: float, rounding_mode: string}>>
     */
    private function buildGraph(Product $product): array
    {
        $graph = [];

        // Always seed the base unit so it is reachable even with no conversion rows.
        $baseUnit = $product->base_unit;
        $graph[$baseUnit][$baseUnit] = ['factor' => 1.0, 'rounding_mode' => 'exact'];

        /** @var Conversion $row */
        foreach ($product->conversions as $row) {
            $factor       = (float) $row->factor;
            $roundingMode = $row->rounding_mode ?? 'exact';

            // Forward edge: from_unit → to_unit
            $graph[$row->from_unit][$row->to_unit] = [
                'factor'        => $factor,
                'rounding_mode' => $roundingMode,
            ];

            // Reverse edge: to_unit → from_unit (inverse factor)
            if ($factor > 0 && ! isset($graph[$row->to_unit][$row->from_unit])) {
                $graph[$row->to_unit][$row->from_unit] = [
                    'factor'        => 1.0 / $factor,
                    'rounding_mode' => 'exact', // inverse edges use exact rounding
                ];
            }
        }

        // Every unit can trivially convert to itself.
        foreach (array_keys($graph) as $unit) {
            $graph[$unit][$unit] ??= ['factor' => 1.0, 'rounding_mode' => 'exact'];
        }

        return $graph;
    }

    /**
     * BFS through the conversion graph to find the accumulated factor and the
     * rounding mode of the final edge.
     *
     * @return array{0: float, 1: string}  [accumulatedFactor, roundingMode]
     * @throws InvalidUnitException
     */
    private function resolveFactor(Product $product, string $fromUnit, string $toUnit): array
    {
        // Trivial case: same unit.
        if ($fromUnit === $toUnit) {
            return [1.0, 'exact'];
        }

        // Also handle the trivial case where fromUnit IS the base unit and
        // toUnit IS the base unit (already handled above, but be explicit).
        $graph = $this->buildGraph($product);

        // BFS
        $queue   = [[$fromUnit, 1.0, 'exact']]; // [currentUnit, accFactor, lastRoundingMode]
        $visited = [$fromUnit => true];

        while (! empty($queue)) {
            [$current, $accFactor, $lastRounding] = array_shift($queue);

            if ($current === $toUnit) {
                return [$accFactor, $lastRounding];
            }

            foreach ($graph[$current] ?? [] as $neighbour => $edge) {
                if (isset($visited[$neighbour])) {
                    continue;
                }

                $visited[$neighbour] = true;
                $queue[]             = [
                    $neighbour,
                    $accFactor * $edge['factor'],
                    $edge['rounding_mode'],
                ];
            }
        }

        throw new InvalidUnitException($fromUnit, $toUnit, $product->sku);
    }

    private function applyRounding(float $value, string $mode): float
    {
        return match ($mode) {
            'ceil'  => (float) ceil($value),
            'floor' => (float) floor($value),
            'round' => (float) round($value),
            default => $value, // 'exact'
        };
    }
}
