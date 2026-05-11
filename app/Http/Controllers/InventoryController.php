<?php

namespace App\Http\Controllers;

use App\Domain\Kernel\Contracts\AuditServiceInterface;
use App\Domain\Kernel\Contracts\InventoryServiceInterface;
use App\Domain\Kernel\Exceptions\InsufficientStockException;
use App\Http\Requests\AdjustInventoryRequest;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function __construct(
        private readonly InventoryServiceInterface $inventory,
        private readonly AuditServiceInterface $audit,
    ) {}

    // -------------------------------------------------------------------------
    // Stock overview
    // -------------------------------------------------------------------------

    public function index(Request $request): View|JsonResponse
    {
        $query = InventoryItem::query()
            ->with(['product.category'])
            ->join('products', 'inventory_items.product_id', '=', 'products.id')
            ->where('products.is_active', true)
            ->select('inventory_items.*');

        // Filter: low stock only
        if ($request->boolean('low_stock')) {
            $query->whereRaw('inventory_items.quantity_on_hand <= inventory_items.reorder_level')
                  ->where('inventory_items.quantity_on_hand', '>', 0);
        }

        // Filter: out of stock only
        if ($request->boolean('out_of_stock')) {
            $query->where('inventory_items.quantity_on_hand', '<=', 0);
        }

        // Filter: by category
        if ($request->filled('category')) {
            $query->where('products.category_id', $request->integer('category'));
        }

        $items = $query->orderBy('products.name')->paginate(50);

        if ($request->expectsJson()) {
            return response()->json($items);
        }

        // Dashboard alert counts for the view.
        $lowStockCount  = InventoryItem::query()
            ->join('products', 'inventory_items.product_id', '=', 'products.id')
            ->where('products.is_active', true)
            ->whereRaw('inventory_items.quantity_on_hand <= inventory_items.reorder_level')
            ->where('inventory_items.quantity_on_hand', '>', 0)
            ->count();

        $outOfStockCount = InventoryItem::query()
            ->join('products', 'inventory_items.product_id', '=', 'products.id')
            ->where('products.is_active', true)
            ->where('inventory_items.quantity_on_hand', '<=', 0)
            ->count();

        return view('inventory.index', compact('items', 'lowStockCount', 'outOfStockCount'));
    }

    // -------------------------------------------------------------------------
    // Movement timeline for a product
    // -------------------------------------------------------------------------

    public function movements(Product $product, Request $request): View|JsonResponse
    {
        $movements = InventoryMovement::query()
            ->where('product_id', $product->id)
            ->with('actor')
            ->latest()
            ->paginate(50);

        if ($request->expectsJson()) {
            return response()->json($movements);
        }

        $currentStock = $this->inventory->getStock($product->id);

        return view('inventory.movements', compact('product', 'movements', 'currentStock'));
    }

    // -------------------------------------------------------------------------
    // Manual stock adjustment (C2)
    // -------------------------------------------------------------------------

    public function adjust(AdjustInventoryRequest $request): JsonResponse
    {
        $data = $request->validated();

        try {
            $movement = $this->inventory->adjustStock(
                productId:     (int) $data['product_id'],
                deltaQuantity: (float) $data['delta_quantity'],
                movementType:  $data['movement_type'] ?? 'adjustment',
                reason:        $data['reason'],
                actorId:       $request->user()?->id,
            );

            $this->audit->log(
                action:     'inventory.adjusted',
                entityType: Product::class,
                entityId:   (int) $data['product_id'],
                meta:       [
                    'delta'         => $data['delta_quantity'],
                    'movement_type' => $data['movement_type'] ?? 'adjustment',
                    'reason'        => $data['reason'],
                    'stock_after'   => $movement->quantity_after,
                ],
                actorId: $request->user()?->id,
            );

            return response()->json($movement);
        } catch (InsufficientStockException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    // -------------------------------------------------------------------------
    // Alert counts (C3) — used by dashboard and nav badge
    // -------------------------------------------------------------------------

    public function alerts(): JsonResponse
    {
        $lowStock = InventoryItem::query()
            ->join('products', 'inventory_items.product_id', '=', 'products.id')
            ->where('products.is_active', true)
            ->whereRaw('inventory_items.quantity_on_hand <= inventory_items.reorder_level')
            ->where('inventory_items.quantity_on_hand', '>', 0)
            ->with('product.category')
            ->select('inventory_items.*')
            ->get();

        $outOfStock = InventoryItem::query()
            ->join('products', 'inventory_items.product_id', '=', 'products.id')
            ->where('products.is_active', true)
            ->where('inventory_items.quantity_on_hand', '<=', 0)
            ->with('product.category')
            ->select('inventory_items.*')
            ->get();

        return response()->json([
            'low_stock_count'   => $lowStock->count(),
            'out_of_stock_count' => $outOfStock->count(),
            'low_stock'         => $lowStock,
            'out_of_stock'      => $outOfStock,
        ]);
    }
}
