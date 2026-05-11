<?php

namespace Tests\Unit;

use App\Domain\Kernel\Services\PricingService;
use PHPUnit\Framework\TestCase;

class PricingServiceTest extends TestCase
{
    private PricingService $service;

    protected function setUp(): void
    {
        $this->service = new PricingService();
    }

    public function test_calculate_line_total_basic(): void
    {
        $this->assertSame(1500.0, $this->service->calculateLineTotal(150.0, 10.0));
    }

    public function test_calculate_line_total_with_discount(): void
    {
        $this->assertSame(1300.0, $this->service->calculateLineTotal(150.0, 10.0, 200.0));
    }

    public function test_calculate_line_total_discount_cannot_exceed_subtotal(): void
    {
        $this->assertSame(0.0, $this->service->calculateLineTotal(100.0, 1.0, 500.0));
    }

    public function test_calculate_line_total_negative_price_clamped_to_zero(): void
    {
        $this->assertSame(0.0, $this->service->calculateLineTotal(-50.0, 5.0));
    }

    public function test_discount_from_percent(): void
    {
        // 10 % of 1500 = 150
        $this->assertSame(150.0, $this->service->discountFromPercent(150.0, 10.0, 10.0));
    }

    public function test_discount_from_percent_clamped_to_100(): void
    {
        // 150 % is clamped to 100 % → full subtotal
        $this->assertSame(1500.0, $this->service->discountFromPercent(150.0, 10.0, 150.0));
    }

    public function test_discount_percent_calculation(): void
    {
        // 150 discount on 1500 subtotal = 10 %
        $this->assertSame(10.0, $this->service->discountPercent(150.0, 10.0, 150.0));
    }

    public function test_discount_percent_zero_subtotal_returns_zero(): void
    {
        $this->assertSame(0.0, $this->service->discountPercent(0.0, 10.0, 50.0));
    }

    public function test_sum_line_totals(): void
    {
        $this->assertSame(3000.0, $this->service->sumLineTotals([1000.0, 500.0, 1500.0]));
    }

    public function test_sum_line_totals_ignores_negative_values(): void
    {
        $this->assertSame(1000.0, $this->service->sumLineTotals([1000.0, -200.0]));
    }

    public function test_sum_line_totals_empty_array(): void
    {
        $this->assertSame(0.0, $this->service->sumLineTotals([]));
    }
}
