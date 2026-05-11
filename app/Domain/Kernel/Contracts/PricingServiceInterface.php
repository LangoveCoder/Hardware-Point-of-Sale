<?php

namespace App\Domain\Kernel\Contracts;

interface PricingServiceInterface
{
    /**
     * Calculate the line total: (unitPrice × quantity) − discount.
     * Both inputs and the result are clamped to ≥ 0.
     */
    public function calculateLineTotal(float $unitPrice, float $quantity, float $discount = 0.0): float;

    /**
     * Calculate the discount amount from a percentage.
     * Percentage is expressed as 0–100 (e.g. 10 = 10 %).
     */
    public function discountFromPercent(float $unitPrice, float $quantity, float $discountPercent): float;

    /**
     * Calculate the discount percentage given an absolute discount amount.
     * Returns 0 when the subtotal is zero to avoid division by zero.
     */
    public function discountPercent(float $unitPrice, float $quantity, float $discountAmount): float;

    /**
     * Sum an array of line totals into a sale subtotal.
     *
     * @param float[] $lineTotals
     */
    public function sumLineTotals(array $lineTotals): float;
}
