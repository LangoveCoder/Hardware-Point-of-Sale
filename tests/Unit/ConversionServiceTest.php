<?php

namespace Tests\Unit;

use App\Domain\Kernel\Exceptions\InvalidUnitException;
use App\Domain\Kernel\Services\ConversionService;
use App\Models\Conversion;
use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for ConversionService.
 *
 * We build lightweight Product stubs with a pre-loaded conversions collection
 * so no database is needed.
 */
class ConversionServiceTest extends TestCase
{
    private ConversionService $service;

    protected function setUp(): void
    {
        $this->service = new ConversionService();
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * Build a Product stub with a given base_unit and conversion rows.
     *
     * @param array<int, array{from_unit: string, to_unit: string, factor: float, rounding_mode?: string}> $conversions
     */
    private function makeProduct(string $baseUnit, array $conversions = []): Product
    {
        $product            = new Product();
        $product->sku       = 'TEST-001';
        $product->base_unit = $baseUnit;

        $convModels = array_map(function (array $row): Conversion {
            $c                       = new Conversion();
            $c->from_unit            = $row['from_unit'];
            $c->to_unit              = $row['to_unit'];
            $c->factor               = $row['factor'];
            $c->rounding_mode        = $row['rounding_mode'] ?? 'exact';
            $c->is_default_sale_unit = false;

            return $c;
        }, $conversions);

        $product->setRelation('conversions', new Collection($convModels));

        return $product;
    }

    // -------------------------------------------------------------------------
    // Same-unit trivial conversion
    // -------------------------------------------------------------------------

    public function test_same_unit_returns_input_unchanged(): void
    {
        $product = $this->makeProduct('piece');
        $this->assertSame(10.0, $this->service->convert($product, 10.0, 'piece', 'piece'));
    }

    // -------------------------------------------------------------------------
    // Direct single-edge conversions
    // -------------------------------------------------------------------------

    public function test_direct_conversion_piece_to_sqft(): void
    {
        // 1 piece = 4 sqft  →  5 pieces = 20 sqft
        $product = $this->makeProduct('piece', [
            ['from_unit' => 'piece', 'to_unit' => 'sqft', 'factor' => 4.0],
        ]);

        $this->assertSame(20.0, $this->service->convert($product, 5.0, 'piece', 'sqft'));
    }

    public function test_reverse_edge_sqft_to_piece(): void
    {
        // Reverse: 20 sqft ÷ 4 = 5 pieces
        $product = $this->makeProduct('piece', [
            ['from_unit' => 'piece', 'to_unit' => 'sqft', 'factor' => 4.0],
        ]);

        $this->assertSame(5.0, $this->service->convert($product, 20.0, 'sqft', 'piece'));
    }

    // -------------------------------------------------------------------------
    // Multi-hop conversion (BFS path)
    // -------------------------------------------------------------------------

    public function test_multi_hop_box_to_sqft(): void
    {
        // box → piece (×10), piece → sqft (×4)  →  1 box = 40 sqft
        $product = $this->makeProduct('piece', [
            ['from_unit' => 'box',   'to_unit' => 'piece', 'factor' => 10.0],
            ['from_unit' => 'piece', 'to_unit' => 'sqft',  'factor' => 4.0],
        ]);

        $this->assertSame(40.0, $this->service->convert($product, 1.0, 'box', 'sqft'));
    }

    public function test_multi_hop_sqft_to_box(): void
    {
        // 120 sqft ÷ 4 = 30 pieces ÷ 10 = 3 boxes
        $product = $this->makeProduct('piece', [
            ['from_unit' => 'box',   'to_unit' => 'piece', 'factor' => 10.0],
            ['from_unit' => 'piece', 'to_unit' => 'sqft',  'factor' => 4.0],
        ]);

        $this->assertSame(3.0, $this->service->convert($product, 120.0, 'sqft', 'box'));
    }

    // -------------------------------------------------------------------------
    // toBaseUnit / fromBaseUnit
    // -------------------------------------------------------------------------

    public function test_to_base_unit_sqft_to_piece(): void
    {
        // 120 sqft → 30 pieces (base unit)
        $product = $this->makeProduct('piece', [
            ['from_unit' => 'piece', 'to_unit' => 'sqft', 'factor' => 4.0],
        ]);

        $this->assertSame(30.0, $this->service->toBaseUnit($product, 120.0, 'sqft'));
    }

    public function test_from_base_unit_piece_to_sqft(): void
    {
        $product = $this->makeProduct('piece', [
            ['from_unit' => 'piece', 'to_unit' => 'sqft', 'factor' => 4.0],
        ]);

        $this->assertSame(120.0, $this->service->fromBaseUnit($product, 30.0, 'sqft'));
    }

    // -------------------------------------------------------------------------
    // Rounding modes
    // -------------------------------------------------------------------------

    public function test_ceil_rounding_rounds_up(): void
    {
        // 13.75 sqft ÷ 4 = 3.4375 pieces → ceil → 4
        $product = $this->makeProduct('piece', [
            ['from_unit' => 'sqft', 'to_unit' => 'piece', 'factor' => 0.25, 'rounding_mode' => 'ceil'],
        ]);

        $this->assertSame(4.0, $this->service->convert($product, 13.75, 'sqft', 'piece'));
    }

    public function test_exact_rounding_preserves_decimal(): void
    {
        // 13.75 sqft with exact rounding stays 13.75
        $product = $this->makeProduct('sqft', []);

        $this->assertSame(13.75, $this->service->convert($product, 13.75, 'sqft', 'sqft'));
    }

    // -------------------------------------------------------------------------
    // availableUnits / isValidUnit
    // -------------------------------------------------------------------------

    public function test_available_units_includes_base_and_conversion_units(): void
    {
        $product = $this->makeProduct('piece', [
            ['from_unit' => 'piece', 'to_unit' => 'sqft',  'factor' => 4.0],
            ['from_unit' => 'box',   'to_unit' => 'piece',  'factor' => 10.0],
        ]);

        $units = $this->service->availableUnits($product);

        $this->assertContains('piece', $units);
        $this->assertContains('sqft', $units);
        $this->assertContains('box', $units);
    }

    public function test_is_valid_unit_returns_true_for_known_unit(): void
    {
        $product = $this->makeProduct('piece', [
            ['from_unit' => 'piece', 'to_unit' => 'sqft', 'factor' => 4.0],
        ]);

        $this->assertTrue($this->service->isValidUnit($product, 'sqft'));
    }

    public function test_is_valid_unit_returns_false_for_unknown_unit(): void
    {
        $product = $this->makeProduct('piece', []);

        $this->assertFalse($this->service->isValidUnit($product, 'meter'));
    }

    // -------------------------------------------------------------------------
    // Error cases
    // -------------------------------------------------------------------------

    public function test_invalid_unit_throws_exception(): void
    {
        $product = $this->makeProduct('piece', []);

        $this->expectException(InvalidUnitException::class);

        $this->service->convert($product, 10.0, 'piece', 'meter');
    }

    public function test_invalid_unit_exception_carries_unit_names(): void
    {
        $product = $this->makeProduct('piece', []);

        try {
            $this->service->convert($product, 10.0, 'piece', 'meter');
            $this->fail('Expected InvalidUnitException was not thrown.');
        } catch (InvalidUnitException $e) {
            $this->assertSame('piece', $e->fromUnit);
            $this->assertSame('meter', $e->toUnit);
        }
    }
}
