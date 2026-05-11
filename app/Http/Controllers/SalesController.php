<?php

namespace App\Http\Controllers;

use App\Domain\Kernel\Contracts\SaleServiceInterface;
use App\Domain\Kernel\Exceptions\InsufficientStockException;
use App\Domain\Kernel\Exceptions\SaleValidationException;
use App\Domain\Kernel\Services\ReturnService;
use App\Http\Requests\StoreSaleRequest;
use App\Models\CustomerLedgerEntry;
use App\Models\Sale;
use App\Models\SaleReturnItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SalesController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $query = Sale::query()
            ->with(['cashier', 'items', 'returns'])
            ->orderByDesc('created_at');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', $request->date('from'));
        }

        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', $request->date('to'));
        }

        if ($request->filled('cashier')) {
            $query->where('cashier_id', $request->integer('cashier'));
        }

        $sales = $query->paginate(50)->withQueryString();

        if ($request->expectsJson()) {
            return response()->json($sales);
        }

        return view('sales.index', ['sales' => $sales]);
    }

    // -------------------------------------------------------------------------
    // Pre-flight cart validation
    // -------------------------------------------------------------------------

    /**
     * POST /sales/validate
     * Validates stock availability for all cart lines without persisting anything.
     * Returns 200 with empty errors on success, 422 with errors on failure.
     */
    public function validateCart(Request $request, SaleServiceInterface $service): JsonResponse
    {
        $request->validate([
            'items'                      => ['required', 'array', 'min:1'],
            'items.*.product_id'         => ['nullable', 'integer'],
            'items.*.bundle_id'          => ['nullable', 'integer'],
            'items.*.line_type'          => ['required', 'string', 'in:product,bundle,component'],
            'items.*.quantity'           => ['required', 'numeric', 'gt:0'],
        ]);

        $errors = $service->validateSale([
            'items' => $request->input('items'),
        ], preflightOnly: true);

        if (! empty($errors)) {
            return response()->json(['errors' => $errors], 422);
        }

        return response()->json(['ok' => true]);
    }

    // -------------------------------------------------------------------------
    // Create sale
    // -------------------------------------------------------------------------

    public function store(StoreSaleRequest $request, SaleServiceInterface $service): JsonResponse
    {
        try {
            $data = $request->validated();

            // Always set cashier_id from the authenticated session — never trust the client.
            $data['cashier_id'] = $request->user()?->id;

            $sale = $service->createSale($data);

            // Auto-create ledger debit for credit sales.
            if ($sale->payment_method === 'credit' && $sale->customer_id) {
                CustomerLedgerEntry::create([
                    'customer_id' => $sale->customer_id,
                    'entry_type'  => 'debit',
                    'amount'      => $sale->total,
                    'description' => "Sale {$sale->reference}",
                    'sale_id'     => $sale->id,
                    'recorded_by' => $request->user()?->id,
                    'entry_date'  => $sale->sold_at ?? now(),
                ]);
            }

            return response()->json($sale->load('items', 'priceOverrides'), 201);
        } catch (SaleValidationException $e) {
            return response()->json(['message' => $e->getMessage(), 'errors' => $e->errors], 422);
        } catch (InsufficientStockException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    // -------------------------------------------------------------------------
    // Generate a unique invoice reference (called before checkout)
    // -------------------------------------------------------------------------

    /**
     * GET /sales/reference
     * Returns a collision-safe invoice reference for the current year.
     *
     * Uses a DB-level lock so concurrent requests cannot receive the same number.
     */
    public function generateReference(): JsonResponse
    {
        $reference = DB::transaction(function (): string {
            $prefix = 'INV-' . now()->format('Y') . '-';

            // Lock the last row to prevent concurrent reads returning the same number.
            $last = Sale::query()
                ->where('reference', 'like', $prefix . '%')
                ->orderByDesc('reference')
                ->lockForUpdate()
                ->value('reference');

            $next = $last
                ? (int) substr($last, strlen($prefix)) + 1
                : 1;

            return $prefix . str_pad((string) $next, 5, '0', STR_PAD_LEFT);
        });

        return response()->json(['reference' => $reference]);
    }

    // -------------------------------------------------------------------------
    // Receipt data
    // -------------------------------------------------------------------------

    /**
     * GET /sales/{id}/receipt
     * Printable receipt page for a completed sale.
     */
    public function receipt(int $id): View
    {
        /** @var Sale $sale */
        $sale = Sale::query()
            ->with(['items.product', 'items.priceOverrides', 'cashier'])
            ->findOrFail($id);

        return view('sales.receipt', compact('sale'));
    }

    // -------------------------------------------------------------------------
    // Return form
    // -------------------------------------------------------------------------

    public function returnForm(int $id): View
    {
        $sale = Sale::query()
            ->with(['items', 'cashier', 'customer'])
            ->where('status', 'posted')
            ->findOrFail($id);

        $alreadyReturned = SaleReturnItem::query()
            ->whereIn('sale_item_id', $sale->items->pluck('id'))
            ->selectRaw('sale_item_id, SUM(quantity) as returned_qty')
            ->groupBy('sale_item_id')
            ->pluck('returned_qty', 'sale_item_id');

        return view('sales.return', compact('sale', 'alreadyReturned'));
    }

    public function processReturn(Request $request, int $id, ReturnService $service): RedirectResponse
    {
        $sale = Sale::query()->where('status', 'posted')->findOrFail($id);
        $sale->load('items');

        $request->validate([
            'items'         => ['required', 'array'],
            'items.*'       => ['nullable', 'numeric', 'min:0'],
            'refund_method' => ['required', 'string', 'in:cash,account_credit'],
            'reason'        => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $service->processReturn($sale, [
                'items'         => $request->input('items', []),
                'refund_method' => $request->input('refund_method'),
                'reason'        => $request->input('reason'),
            ], $request->user()?->id);

            return redirect()->route('sales.index')
                ->with('success', "Return processed for {$sale->reference}.");
        } catch (\RuntimeException $e) {
            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        }
    }

    // -------------------------------------------------------------------------
    // Void
    // -------------------------------------------------------------------------

    public function void(Request $request, int $id, SaleServiceInterface $service): JsonResponse
    {
        $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ]);

        try {
            $sale = $service->voidSale($id, $request->string('reason'), $request->user()?->id);

            return response()->json($sale);
        } catch (SaleValidationException $e) {
            return response()->json(['message' => $e->getMessage(), 'errors' => $e->errors], 422);
        }
    }
}
