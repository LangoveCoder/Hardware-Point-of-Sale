<?php

namespace App\Http\Controllers;

use App\Domain\Kernel\Contracts\AuditServiceInterface;
use App\Domain\Kernel\Contracts\ConversionServiceInterface;
use App\Domain\Kernel\Contracts\InventoryServiceInterface;
use App\Http\Requests\StoreProductRequest;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductsController extends Controller
{
    public function __construct(
        private readonly InventoryServiceInterface $inventory,
        private readonly ConversionServiceInterface $conversion,
        private readonly AuditServiceInterface $audit,
    ) {}

    // -------------------------------------------------------------------------
    // Product listing (admin/manager view)
    // -------------------------------------------------------------------------

    public function index(Request $request): View|JsonResponse
    {
        $query = Product::query()
            ->with(['category', 'conversions'])
            ->where('is_active', true)
            ->orderBy('name');

        if ($request->filled('category')) {
            $query->where('category_id', $request->integer('category'));
        }

        if ($request->filled('type')) {
            $query->where('product_type', $request->string('type'));
        }

        $products = $query->paginate(50);

        if ($request->expectsJson()) {
            return response()->json($products);
        }

        $categories = Category::query()->where('is_active', true)->orderBy('name')->get();

        return view('products.index', compact('products', 'categories'));
    }

    // -------------------------------------------------------------------------
    // POS product search — fast, JSON only
    // -------------------------------------------------------------------------

    /**
     * Search products by SKU, barcode, or name.
     * Returns up to 20 results with stock and available units.
     *
     * GET /products/search?q=tile&limit=20
     */
    public function search(Request $request): JsonResponse
    {
        $q     = trim((string) $request->string('q'));
        $limit = min($request->integer('limit', 20), 50);

        if (strlen($q) < 1) {
            return response()->json([]);
        }

        $products = Product::query()
            ->with(['category', 'conversions', 'inventoryItem'])
            ->where('is_active', true)
            ->where(function ($query) use ($q): void {
                $query->where('name', 'like', "%{$q}%")
                    ->orWhere('sku', 'like', "%{$q}%")
                    ->orWhere('barcode', 'like', "%{$q}%");
            })
            ->orderByRaw("CASE WHEN sku = ? THEN 0 WHEN barcode = ? THEN 1 ELSE 2 END", [$q, $q])
            ->orderBy('name')
            ->limit($limit)
            ->get();

        return response()->json($products->map(fn (Product $p) => $this->formatProductCard($p)));
    }

    // -------------------------------------------------------------------------
    // Single product detail (for product card in POS)
    // -------------------------------------------------------------------------

    public function show(Product $product): JsonResponse
    {
        $product->load(['category', 'conversions', 'inventoryItem']);

        return response()->json($this->formatProductCard($product));
    }

    // -------------------------------------------------------------------------
    // Barcode lookup
    // -------------------------------------------------------------------------

    /**
     * Resolve a barcode string to a product.
     * Accepts both the internal HW-{CATEGORY}-{ID} format and raw barcodes.
     *
     * GET /products/barcode/HW-TILE-00001
     */
    public function findByBarcode(string $barcode): JsonResponse
    {
        // Try internal SKU format first (HW-CATEGORY-ID).
        $product = Product::query()
            ->with(['category', 'conversions', 'inventoryItem'])
            ->where(function ($q) use ($barcode): void {
                $q->where('sku', $barcode)->orWhere('barcode', $barcode);
            })
            ->where('is_active', true)
            ->first();

        if (! $product) {
            return response()->json(['message' => 'Product not found.'], 404);
        }

        return response()->json($this->formatProductCard($product));
    }

    // -------------------------------------------------------------------------
    // Measurement calculator (POS tile/marble flow)
    // -------------------------------------------------------------------------

    /**
     * Convert a measurement input to base quantity and suggest a final quantity.
     *
     * POST /products/{product}/calculate
     * Body: { from_unit: "sqft", quantity: 120 }
     *
     * Returns:
     *   calculated_base_qty  — exact base-unit result (e.g. 30.0 pieces)
     *   suggested_qty        — ceil-rounded for customer (e.g. 30 pieces)
     *   from_unit            — input unit
     *   to_unit              — base unit
     *   factor               — conversion factor used
     *   breakdown            — human-readable string e.g. "120 sqft ÷ 4 = 30 pieces"
     */
    public function calculate(Request $request, Product $product): JsonResponse
    {
        $request->validate([
            'from_unit' => ['required', 'string', 'max:20'],
            'quantity'  => ['required', 'numeric', 'gt:0'],
        ]);

        $product->load('conversions');

        $fromUnit = $request->string('from_unit')->toString();
        $quantity = (float) $request->input('quantity');
        $baseUnit = $product->base_unit;

        // Validate the unit is known for this product.
        if (! $this->conversion->isValidUnit($product, $fromUnit)) {
            return response()->json([
                'message' => "Unit '{$fromUnit}' is not valid for product '{$product->sku}'.",
            ], 422);
        }

        // If already in base unit — no conversion needed.
        if ($fromUnit === $baseUnit) {
            return response()->json([
                'calculated_base_qty' => $quantity,
                'suggested_qty'       => $quantity,
                'from_unit'           => $fromUnit,
                'to_unit'             => $baseUnit,
                'factor'              => 1.0,
                'breakdown'           => "{$quantity} {$fromUnit} (already in base unit)",
                'is_exact'            => true,
            ]);
        }

        // Convert to base unit (exact, no rounding — for inventory deduction).
        $exactBase = $this->conversion->toBaseUnit($product, $quantity, $fromUnit);

        // Suggested qty uses ceil rounding (PRD: always round UP for customer quantities).
        $suggestedQty = (float) ceil($exactBase);

        // Compute the factor for the breakdown string.
        $factor = $quantity > 0 ? round($exactBase / $quantity, 6) : 0;

        // Human-readable breakdown.
        $breakdown = "{$quantity} {$fromUnit} → {$exactBase} {$baseUnit}";
        if ($suggestedQty !== $exactBase) {
            $breakdown .= " (rounded up to {$suggestedQty})";
        }

        return response()->json([
            'calculated_base_qty' => $exactBase,
            'suggested_qty'       => $suggestedQty,
            'from_unit'           => $fromUnit,
            'to_unit'             => $baseUnit,
            'factor'              => $factor,
            'breakdown'           => $breakdown,
            'is_exact'            => $suggestedQty === $exactBase,
        ]);
    }

    // -------------------------------------------------------------------------
    // Create form
    // -------------------------------------------------------------------------

    public function create(): View
    {
        $categories = Category::query()->where('is_active', true)->orderBy('name')->get();

        return view('products.create', compact('categories'));
    }

    // -------------------------------------------------------------------------
    // Store (admin/manager)
    // -------------------------------------------------------------------------

    public function store(StoreProductRequest $request): JsonResponse|RedirectResponse
    {
        $data = $request->validated();

        // Auto-generate SKU in HW-{CATEGORY_CODE}-{ID} format if not provided.
        // We create without SKU first to get the ID, then update.
        if (empty($data['sku'])) {
            $product = Product::query()->create(array_merge($data, ['sku' => 'TEMP']));
            $product->load('category');
            /** @var \App\Models\Category|null $cat */
            $cat  = $product->category;
            $code = $cat !== null ? $cat->code : 'GEN';
            $product->sku = sprintf('HW-%s-%05d', strtoupper($code), $product->id);
            $product->save();
        } else {
            $product = Product::query()->create($data);
        }

        $product->load(['category', 'conversions', 'inventoryItem']);

        $this->audit->log('product.created', Product::class, $product->id, [
            'sku'  => $product->sku,
            'name' => $product->name,
            'type' => $product->product_type,
        ], $request->user()?->id);

        if ($request->expectsJson()) {
            return response()->json($this->formatProductCard($product), 201);
        }

        return redirect()->route('products.index')->with('success', "Product \"{$product->name}\" created.");
    }

    // -------------------------------------------------------------------------
    // Edit form
    // -------------------------------------------------------------------------

    public function edit(Product $product): View
    {
        $categories = Category::query()->where('is_active', true)->orderBy('name')->get();
        $product->load(['category', 'conversions']);

        return view('products.edit', compact('product', 'categories'));
    }

    // -------------------------------------------------------------------------
    // Update (admin/manager)
    // -------------------------------------------------------------------------

    public function update(Request $request, Product $product): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'name'          => ['sometimes', 'string', 'max:255'],
            'base_price'    => ['sometimes', 'numeric', 'min:0'],
            'cost_price'    => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'reorder_level' => ['sometimes', 'numeric', 'min:0'],
            'sale_unit'     => ['sometimes', 'nullable', 'string', 'max:20'],
            'is_active'     => ['sometimes', 'boolean'],
            'category_id'   => ['sometimes', 'nullable', 'integer', 'exists:categories,id'],
        ]);

        $product->update($data);

        $this->audit->log('product.updated', Product::class, $product->id, $data, $request->user()?->id);

        if ($request->expectsJson()) {
            return response()->json($this->formatProductCard($product->load(['category', 'conversions', 'inventoryItem'])));
        }

        return redirect()->route('products.index')->with('success', "Product \"{$product->name}\" updated.");
    }

    // -------------------------------------------------------------------------
    // Destroy / deactivate (admin/manager)
    // -------------------------------------------------------------------------

    public function destroy(Request $request, Product $product): RedirectResponse|JsonResponse
    {
        $product->update(['is_active' => false]);

        $this->audit->log('product.deactivated', Product::class, $product->id, ['name' => $product->name], $request->user()?->id);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Product deactivated.']);
        }

        return redirect()->route('products.index')->with('success', "Product \"{$product->name}\" deactivated.");
    }

    // -------------------------------------------------------------------------
    // Internal helpers
    // -------------------------------------------------------------------------

    /**
     * Format a product into the shape the POS cart component expects.
     *
     * @return array<string, mixed>
     */
    private function formatProductCard(Product $product): array
    {
        $stock          = $this->inventory->getStock($product->id);
        $availableUnits = $this->conversion->availableUnits($product);

        /** @var \App\Models\Category|null $category */
        $category = $product->category;

        // Stock expressed in base unit and in the default sale unit (if different).
        $stockDisplay = [
            'base_qty'  => $stock,
            'base_unit' => $product->base_unit,
        ];

        if ($product->sale_unit && $product->sale_unit !== $product->base_unit && $stock > 0) {
            try {
                $stockDisplay['sale_qty']  = $this->conversion->fromBaseUnit($product, $stock, $product->sale_unit);
                $stockDisplay['sale_unit'] = $product->sale_unit;
            } catch (\Throwable) {
                // Conversion not configured yet — show base only.
            }
        }

        return [
            'id'              => $product->id,
            'sku'             => $product->sku,
            'barcode'         => $product->barcode,
            'name'            => $product->name,
            'product_type'    => $product->product_type,
            'base_unit'       => $product->base_unit,
            'sale_unit'       => $product->sale_unit ?? $product->base_unit,
            'base_price'      => (float) $product->base_price,
            'cost_price'      => (float) $product->cost_price,
            'category'        => $category?->name,
            'category_code'   => $category?->code,
            'stock'           => $stockDisplay,
            'available_units' => $availableUnits,
            'reorder_level'   => (float) $product->reorder_level,
            'low_stock'       => $stock <= (float) $product->reorder_level && $stock > 0,
            'out_of_stock'    => $stock <= 0,
        ];
    }
}
