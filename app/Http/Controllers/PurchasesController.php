<?php

namespace App\Http\Controllers;

use App\Domain\Kernel\Contracts\ConversionServiceInterface;
use App\Domain\Kernel\Contracts\PurchaseServiceInterface;
use App\Domain\Kernel\Exceptions\SaleValidationException;
use App\Http\Requests\StorePurchaseRequest;
use App\Models\Product;
use App\Models\Purchase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PurchasesController extends Controller
{
    public function __construct(
        private readonly PurchaseServiceInterface $purchaseService,
        private readonly ConversionServiceInterface $conversion,
    ) {}

    // -------------------------------------------------------------------------
    // Listing
    // -------------------------------------------------------------------------

    public function index(Request $request): View|JsonResponse
    {
        $query = Purchase::query()
            ->with(['creator', 'items.product'])
            ->latest('received_at');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->string('payment_status'));
        }

        if ($request->filled('supplier')) {
            $query->where('supplier_name', 'like', '%' . $request->string('supplier') . '%');
        }

        $purchases = $query->paginate(25);

        if ($request->expectsJson()) {
            return response()->json($purchases);
        }

        return view('purchases.index', compact('purchases'));
    }

    // -------------------------------------------------------------------------
    // Show single purchase
    // -------------------------------------------------------------------------

    public function show(Purchase $purchase): View|JsonResponse
    {
        $purchase->load(['creator', 'items.product']);

        if (request()->expectsJson()) {
            return response()->json($purchase);
        }

        return view('purchases.show', compact('purchase'));
    }

    // -------------------------------------------------------------------------
    // Create purchase entry form
    // -------------------------------------------------------------------------

    public function create(): View
    {
        return view('purchases.create');
    }

    // -------------------------------------------------------------------------
    // Auto-generate purchase reference
    // -------------------------------------------------------------------------

    public function generateReference(): JsonResponse
    {
        $reference = \Illuminate\Support\Facades\DB::transaction(function (): string {
            $prefix = 'PO-' . now()->format('Y') . '-';
            $last   = Purchase::query()
                ->where('reference', 'like', $prefix . '%')
                ->orderByDesc('reference')
                ->lockForUpdate()
                ->value('reference');

            $next = $last ? (int) substr($last, strlen($prefix)) + 1 : 1;

            return $prefix . str_pad((string) $next, 5, '0', STR_PAD_LEFT);
        });

        return response()->json(['reference' => $reference]);
    }

    // -------------------------------------------------------------------------
    // Store — receive purchase immediately (status = received)
    // -------------------------------------------------------------------------

    public function store(StorePurchaseRequest $request): JsonResponse
    {
        try {
            $purchase = $this->purchaseService->receivePurchase(
                $request->validated(),
                $request->user()?->id,
            );

            return response()->json($purchase, 201);
        } catch (SaleValidationException $e) {
            return response()->json(['message' => $e->getMessage(), 'errors' => $e->errors], 422);
        }
    }

    // -------------------------------------------------------------------------
    // Finalize a draft purchase (post stock movements)
    // -------------------------------------------------------------------------

    public function finalize(int $id, Request $request): \Illuminate\Http\RedirectResponse|JsonResponse
    {
        try {
            $purchase = $this->purchaseService->finalizePurchase($id, $request->user()?->id);

            if ($request->expectsJson()) {
                return response()->json($purchase);
            }

            return redirect()->route('purchases.show', $purchase->id)
                ->with('success', "Purchase {$purchase->reference} finalized — stock updated.");
        } catch (SaleValidationException $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage(), 'errors' => $e->errors], 422);
            }

            return redirect()->back()->withErrors(['status' => $e->getMessage()]);
        }
    }

    // -------------------------------------------------------------------------
    // Product unit conversion helper (for purchase entry form)
    // -------------------------------------------------------------------------

    /**
     * GET /purchases/products/{product}/units
     * Returns available units and conversion factors for a product.
     */
    public function productUnits(Product $product): JsonResponse
    {
        $product->load('conversions');

        return response()->json([
            'id'              => $product->id,
            'name'            => $product->name,
            'sku'             => $product->sku,
            'base_unit'       => $product->base_unit,
            'available_units' => $this->conversion->availableUnits($product),
        ]);
    }
}
