<?php

namespace App\Domain\Kernel\Services;

use App\Domain\Kernel\Contracts\PricingServiceInterface;

class PricingService implements PricingServiceInterface
{
    public function calculateLineTotal(float $unitPrice, float $quantity, float $discount = 0.0): float
    {
        $subtotal = max($unitPrice * $quantity, 0.0);
        $discount = max($discount, 0.0);

        return max($subtotal - $discount, 0.0);
    }

    public function discountFromPercent(float $unitPrice, float $quantity, float $discountPercent): float
    {
        $subtotal = max($unitPrice * $quantity, 0.0);
        $percent  = min(max($discountPercent, 0.0), 100.0);

        return round($subtotal * $percent / 100, 2);
    }

    public function discountPercent(float $unitPrice, float $quantity, float $discountAmount): float
    {
        $subtotal = max($unitPrice * $quantity, 0.0);

        if ($subtotal <= 0.0) {
            return 0.0;
        }

        return round(min(max($discountAmount, 0.0), $subtotal) / $subtotal * 100, 3);
    }

    public function sumLineTotals(array $lineTotals): float
    {
        return array_reduce($lineTotals, fn (float $carry, float $line) => $carry + max($line, 0.0), 0.0);
    }
}
