<?php

namespace App\Http\Controllers;

use App\Models\CustomerLedgerEntry;
use App\Models\ExpenseEntry;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\PriceOverride;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleReturn;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportsController extends Controller
{
    // -------------------------------------------------------------------------
    // Reports hub
    // -------------------------------------------------------------------------

    public function index(): View
    {
        return view('reports.index');
    }

    // -------------------------------------------------------------------------
    // D1a — Daily Sales Report
    // -------------------------------------------------------------------------

    public function sales(Request $request): View|JsonResponse
    {
        $from = $request->date('from', 'Y-m-d') ?? now()->startOfDay();
        $to   = ($request->date('to', 'Y-m-d') ?? now())->endOfDay();

        // Summary totals.
        $summary = Sale::query()
            ->where('status', 'posted')
            ->whereBetween('sold_at', [$from, $to])
            ->selectRaw('
                COUNT(*) as transaction_count,
                COALESCE(SUM(total), 0) as total_revenue,
                COALESCE(SUM(discount_total), 0) as total_discount,
                COALESCE(AVG(total), 0) as avg_basket
            ')
            ->first();

        // Payment method breakdown.
        $paymentBreakdown = Sale::query()
            ->where('status', 'posted')
            ->whereBetween('sold_at', [$from, $to])
            ->selectRaw('payment_method, COUNT(*) as count, COALESCE(SUM(total), 0) as amount')
            ->groupBy('payment_method')
            ->get();

        // Top-selling products by revenue.
        $topProducts = SaleItem::query()
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->join('products', 'sale_items.product_id', '=', 'products.id')
            ->where('sales.status', 'posted')
            ->where('sale_items.line_type', 'product')
            ->whereBetween('sales.sold_at', [$from, $to])
            ->selectRaw('
                products.id,
                products.name,
                products.sku,
                products.base_unit,
                SUM(sale_items.quantity) as total_qty,
                SUM(sale_items.line_total) as total_revenue
            ')
            ->groupBy('products.id', 'products.name', 'products.sku', 'products.base_unit')
            ->orderByDesc('total_revenue')
            ->limit(10)
            ->get();

        // Daily breakdown (one row per day in range).
        $dailyBreakdown = Sale::query()
            ->where('status', 'posted')
            ->whereBetween('sold_at', [$from, $to])
            ->selectRaw("
                DATE(sold_at) as sale_date,
                COUNT(*) as transaction_count,
                COALESCE(SUM(total), 0) as daily_total
            ")
            ->groupByRaw('DATE(sold_at)')
            ->orderBy('sale_date')
            ->get();

        $totalReturns = (float) SaleReturn::query()
            ->join('sales', 'sale_returns.sale_id', '=', 'sales.id')
            ->where('sales.status', 'posted')
            ->whereBetween('sale_returns.created_at', [$from, $to])
            ->sum('sale_returns.total_refund');

        $netRevenue = (float) $summary->total_revenue - $totalReturns;

        $data = compact('summary', 'paymentBreakdown', 'topProducts', 'dailyBreakdown', 'from', 'to', 'totalReturns', 'netRevenue');

        if ($request->expectsJson()) {
            return response()->json($data);
        }

        return view('reports.sales', $data);
    }

    // -------------------------------------------------------------------------
    // D1b — Inventory Report
    // -------------------------------------------------------------------------

    public function inventory(Request $request): View|JsonResponse
    {
        $categoryId = $request->integer('category') ?: null;

        $query = InventoryItem::query()
            ->join('products', 'inventory_items.product_id', '=', 'products.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->where('products.is_active', true)
            ->select(
                'inventory_items.*',
                'products.name as product_name',
                'products.sku',
                'products.base_unit',
                'products.cost_price',
                'products.reorder_level as product_reorder_level',
                'categories.name as category_name',
            );

        if ($categoryId) {
            $query->where('products.category_id', $categoryId);
        }

        $items = $query->orderBy('products.name')->get();

        // Aggregate stats.
        $totalStockValue = $items->sum(function ($item): float {
            /** @var \App\Models\InventoryItem $item */
            return (float) $item->quantity_on_hand * (float) $item->getAttribute('cost_price');
        });
        $lowStockCount   = $items->filter(fn ($item) => (float) $item->quantity_on_hand > 0 && (float) $item->quantity_on_hand <= (float) $item->reorder_level)->count();
        $outOfStockCount = $items->filter(fn ($item) => (float) $item->quantity_on_hand <= 0)->count();

        $data = compact('items', 'totalStockValue', 'lowStockCount', 'outOfStockCount', 'categoryId');

        if ($request->expectsJson()) {
            return response()->json($data);
        }

        return view('reports.inventory', $data);
    }

    // -------------------------------------------------------------------------
    // D1c — Price Override Audit Report
    // -------------------------------------------------------------------------

    public function overrides(Request $request): View|JsonResponse
    {
        $from = $request->date('from', 'Y-m-d') ?? now()->startOfMonth();
        $to   = ($request->date('to', 'Y-m-d') ?? now())->endOfDay();

        $overrides = PriceOverride::query()
            ->join('sales', 'price_overrides.sale_id', '=', 'sales.id')
            ->join('sale_items', 'price_overrides.sale_item_id', '=', 'sale_items.id')
            ->leftJoin('users', 'price_overrides.actor_id', '=', 'users.id')
            ->leftJoin('products', 'sale_items.product_id', '=', 'products.id')
            ->whereBetween('price_overrides.overridden_at', [$from, $to])
            ->select(
                'price_overrides.*',
                'sales.reference as sale_reference',
                'users.name as actor_name',
                'products.name as product_name',
                'products.sku as product_sku',
            )
            ->orderByDesc('price_overrides.overridden_at')
            ->paginate(50);

        // Summary stats.
        $summary = PriceOverride::query()
            ->whereBetween('overridden_at', [$from, $to])
            ->selectRaw('
                COUNT(*) as override_count,
                COALESCE(SUM(discount_amount), 0) as total_discount,
                COALESCE(AVG(discount_percent), 0) as avg_discount_pct
            ')
            ->first();

        // By user.
        $byUser = PriceOverride::query()
            ->leftJoin('users', 'price_overrides.actor_id', '=', 'users.id')
            ->whereBetween('price_overrides.overridden_at', [$from, $to])
            ->selectRaw('COALESCE(users.name, \'Unknown\') as name, COUNT(*) as count, COALESCE(SUM(discount_amount), 0) as total_discount')
            ->groupByRaw('price_overrides.actor_id, users.name')
            ->orderByDesc('total_discount')
            ->get();

        $data = compact('overrides', 'summary', 'byUser', 'from', 'to');

        if ($request->expectsJson()) {
            return response()->json($data);
        }

        return view('reports.overrides', $data);
    }

    // -------------------------------------------------------------------------
    // D2 — Print-friendly (no layout wrapper)
    // -------------------------------------------------------------------------

    public function salesPrint(Request $request): View
    {
        $response = $this->sales($request);

        $data = $response instanceof View ? $response->getData() : [];

        return view('reports.print.sales', $data);
    }

    public function inventoryPrint(Request $request): View
    {
        $response = $this->inventory($request);

        $data = $response instanceof View ? $response->getData() : [];

        return view('reports.print.inventory', $data);
    }

    public function salesCsv(Request $request): StreamedResponse
    {
        $data = $this->viewData($this->sales($request));

        return $this->csvDownload('sales-report.csv', function ($out) use ($data): void {
            fputcsv($out, ['Metric', 'Value']);
            fputcsv($out, ['From', $data['from']->toDateString()]);
            fputcsv($out, ['To', $data['to']->toDateString()]);
            fputcsv($out, ['Total revenue', $data['summary']->total_revenue]);
            fputcsv($out, ['Transactions', $data['summary']->transaction_count]);
            fputcsv($out, ['Average basket', $data['summary']->avg_basket]);
            fputcsv($out, ['Total discount', $data['summary']->total_discount]);
            fputcsv($out, []);
            fputcsv($out, ['Top Products']);
            fputcsv($out, ['SKU', 'Product', 'Quantity', 'Base Unit', 'Revenue']);

            foreach ($data['topProducts'] as $product) {
                fputcsv($out, [$product->sku, $product->name, $product->total_qty, $product->base_unit, $product->total_revenue]);
            }

            fputcsv($out, []);
            fputcsv($out, ['Payment Method', 'Transactions', 'Amount']);

            foreach ($data['paymentBreakdown'] as $payment) {
                fputcsv($out, [$payment->payment_method, $payment->count, $payment->amount]);
            }
        });
    }

    public function inventoryCsv(Request $request): StreamedResponse
    {
        $data = $this->viewData($this->inventory($request));

        return $this->csvDownload('inventory-report.csv', function ($out) use ($data): void {
            fputcsv($out, ['SKU', 'Product', 'Category', 'On Hand', 'Base Unit', 'Reorder Level', 'Cost Price', 'Stock Value', 'Status']);

            foreach ($data['items'] as $item) {
                $qty = (float) $item->quantity_on_hand;
                $reorder = (float) $item->reorder_level;
                $status = $qty <= 0 ? 'Out' : ($qty <= $reorder ? 'Low' : 'OK');

                fputcsv($out, [
                    $item->sku,
                    $item->product_name,
                    $item->category_name,
                    $qty,
                    $item->base_unit,
                    $reorder,
                    (float) $item->cost_price,
                    $qty * (float) $item->cost_price,
                    $status,
                ]);
            }
        });
    }

    public function overridesCsv(Request $request): StreamedResponse
    {
        $data = $this->viewData($this->overrides($request));

        return $this->csvDownload('price-overrides-report.csv', function ($out) use ($data): void {
            fputcsv($out, ['Date', 'Sale', 'Product', 'Original Price', 'Override Price', 'Discount Amount', 'Discount %', 'Actor', 'Reason']);

            foreach ($data['overrides'] as $override) {
                fputcsv($out, [
                    $override->overridden_at,
                    $override->sale_reference,
                    $override->product_name,
                    $override->original_price,
                    $override->override_price,
                    $override->discount_amount,
                    $override->discount_percent,
                    $override->actor_name ?? 'Unknown',
                    $override->reason,
                ]);
            }
        });
    }

    public function salesPdf(Request $request): Response
    {
        $data = $this->viewData($this->sales($request));

        return $this->pdfDownload('sales-report.pdf', [
            'MeasurePOS Sales Report',
            'From: '.$data['from']->toDateString().'  To: '.$data['to']->toDateString(),
            'Total revenue: PKR '.number_format((float) $data['summary']->total_revenue, 2),
            'Transactions: '.$data['summary']->transaction_count,
            'Average basket: PKR '.number_format((float) $data['summary']->avg_basket, 2),
            'Total discount: PKR '.number_format((float) $data['summary']->total_discount, 2),
            '',
            'Top products:',
            ...$data['topProducts']->map(fn ($p) => "{$p->sku}  {$p->name}  {$p->total_qty} {$p->base_unit}  PKR ".number_format((float) $p->total_revenue, 2))->all(),
        ]);
    }

    public function inventoryPdf(Request $request): Response
    {
        $data = $this->viewData($this->inventory($request));

        return $this->pdfDownload('inventory-report.pdf', [
            'MeasurePOS Inventory Report',
            'Total stock value: PKR '.number_format((float) $data['totalStockValue'], 2),
            'Low stock SKUs: '.$data['lowStockCount'],
            'Out of stock SKUs: '.$data['outOfStockCount'],
            '',
            'Stock levels:',
            ...$data['items']->take(60)->map(fn ($i) => "{$i->sku}  {$i->product_name}  {$i->quantity_on_hand} {$i->base_unit}")->all(),
        ]);
    }

    public function overridesPdf(Request $request): Response
    {
        $data = $this->viewData($this->overrides($request));

        return $this->pdfDownload('price-overrides-report.pdf', [
            'MeasurePOS Price Override Audit',
            'From: '.$data['from']->toDateString().'  To: '.$data['to']->toDateString(),
            'Overrides: '.$data['summary']->override_count,
            'Total discount: PKR '.number_format((float) $data['summary']->total_discount, 2),
            'Average discount: '.number_format((float) $data['summary']->avg_discount_pct, 1).'%',
            '',
            'Recent overrides:',
            ...$data['overrides']->getCollection()->take(60)->map(fn ($o) => "{$o->sale_reference}  {$o->product_name}  PKR {$o->original_price} -> {$o->override_price}")->all(),
        ]);
    }

    // -------------------------------------------------------------------------
    // Damage / write-off report
    // -------------------------------------------------------------------------

    public function damage(Request $request): View
    {
        $from = $request->date('from', 'Y-m-d') ?? now()->startOfMonth();
        $to   = ($request->date('to', 'Y-m-d') ?? now())->endOfDay();

        $movements = InventoryMovement::query()
            ->join('products', 'inventory_movements.product_id', '=', 'products.id')
            ->where('inventory_movements.movement_type', 'damage')
            ->whereBetween('inventory_movements.created_at', [$from, $to])
            ->select(
                'inventory_movements.*',
                'products.name as product_name',
                'products.sku',
                'products.base_unit',
                'products.cost_price',
            )
            ->orderByDesc('inventory_movements.created_at')
            ->paginate(50);

        $summary = InventoryMovement::query()
            ->join('products', 'inventory_movements.product_id', '=', 'products.id')
            ->where('inventory_movements.movement_type', 'damage')
            ->whereBetween('inventory_movements.created_at', [$from, $to])
            ->selectRaw('
                COUNT(*) as incident_count,
                SUM(ABS(inventory_movements.quantity_delta)) as total_qty_lost,
                SUM(ABS(inventory_movements.quantity_delta) * COALESCE(inventory_movements.unit_cost, products.cost_price, 0)) as estimated_loss_value
            ')
            ->first();

        $byProduct = InventoryMovement::query()
            ->join('products', 'inventory_movements.product_id', '=', 'products.id')
            ->where('inventory_movements.movement_type', 'damage')
            ->whereBetween('inventory_movements.created_at', [$from, $to])
            ->selectRaw('
                products.id,
                products.name as product_name,
                products.sku,
                products.base_unit,
                COUNT(*) as incident_count,
                SUM(ABS(inventory_movements.quantity_delta)) as total_qty_lost,
                SUM(ABS(inventory_movements.quantity_delta) * COALESCE(inventory_movements.unit_cost, products.cost_price, 0)) as estimated_loss_value
            ')
            ->groupBy('products.id', 'products.name', 'products.sku', 'products.base_unit')
            ->orderByDesc('estimated_loss_value')
            ->get();

        return view('reports.damage', compact('movements', 'summary', 'byProduct', 'from', 'to'));
    }

    // -------------------------------------------------------------------------
    // Annual P&L + Zakat summary
    // -------------------------------------------------------------------------

    public function annualSummary(Request $request): View
    {
        $year = $request->integer('year') ?: now()->year;

        $yearFrom = \Carbon\Carbon::create($year, 1, 1)->startOfYear();
        $yearTo   = $yearFrom->copy()->endOfYear();

        $grossRevenue = (float) Sale::query()
            ->where('status', 'posted')
            ->whereBetween('sold_at', [$yearFrom, $yearTo])
            ->sum('total');

        $yearReturns = (float) SaleReturn::query()
            ->join('sales', 'sale_returns.sale_id', '=', 'sales.id')
            ->where('sales.status', 'posted')
            ->whereBetween('sale_returns.created_at', [$yearFrom, $yearTo])
            ->sum('sale_returns.total_refund');

        $revenue = $grossRevenue - $yearReturns;

        $cogsPurchased = (float) Purchase::query()
            ->where('status', 'posted')
            ->whereBetween('received_at', [$yearFrom, $yearTo])
            ->sum('total');

        $grossProfit = $revenue - $cogsPurchased;

        $expensesByCategory = ExpenseEntry::query()
            ->whereBetween('entry_date', [$yearFrom, $yearTo])
            ->selectRaw('category, SUM(amount) as total')
            ->groupBy('category')
            ->pluck('total', 'category')
            ->map(fn ($v) => (float) $v);

        $totalExpenses = (float) $expensesByCategory->sum();
        $netProfit     = $grossProfit - $totalExpenses;

        // Monthly breakdown — 12 lightweight queries, DB-agnostic.
        $monthlyRevenue = [];
        for ($m = 1; $m <= 12; $m++) {
            $mFrom = \Carbon\Carbon::create($year, $m, 1)->startOfMonth();
            $mTo   = $mFrom->copy()->endOfMonth();
            $monthlyRevenue[$m] = Sale::query()
                ->where('status', 'posted')
                ->whereBetween('sold_at', [$mFrom, $mTo])
                ->selectRaw('COALESCE(SUM(total), 0) as total, COUNT(*) as tx_count')
                ->first();
        }

        // Zakat base (snapshot at report time).
        $inventoryValue = (float) InventoryItem::query()
            ->join('products', 'inventory_items.product_id', '=', 'products.id')
            ->selectRaw('SUM(inventory_items.quantity_on_hand * COALESCE(products.cost_price, 0)) as val')
            ->value('val');

        $receivables = (float) CustomerLedgerEntry::query()
            ->selectRaw("SUM(CASE WHEN entry_type = 'debit' THEN amount ELSE -amount END) as net")
            ->value('net');
        $receivables = max($receivables, 0.0);

        $payables = (float) Purchase::query()
            ->where('payment_status', 'pending')
            ->selectRaw('COALESCE(SUM(total - amount_paid), 0) as owed')
            ->value('owed');
        $payables = max($payables, 0.0);

        $zakatBase = max($inventoryValue + $receivables - $payables, 0.0);
        $zakatDue  = round($zakatBase * 0.025, 2);

        $categories = ExpenseEntry::categories();

        return view('reports.annual', compact(
            'year', 'grossRevenue', 'yearReturns', 'revenue', 'cogsPurchased', 'grossProfit',
            'expensesByCategory', 'totalExpenses', 'netProfit',
            'monthlyRevenue', 'inventoryValue', 'receivables',
            'payables', 'zakatBase', 'zakatDue', 'categories'
        ));
    }

    private function viewData(View|JsonResponse $response): array
    {
        return $response instanceof View ? $response->getData() : [];
    }

    private function csvDownload(string $filename, callable $writer): StreamedResponse
    {
        return response()->streamDownload(function () use ($writer): void {
            $out = fopen('php://output', 'w');
            $writer($out);
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Small dependency-free PDF writer for plain operational reports.
     *
     * @param list<string> $lines
     */
    private function pdfDownload(string $filename, array $lines): Response
    {
        $content = "BT\n/F1 11 Tf\n50 780 Td\n14 TL\n";

        foreach ($lines as $line) {
            $content .= '('.$this->pdfText($line).") Tj\nT*\n";
        }

        $content .= "ET";
        $objects = [
            '1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj',
            '2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj',
            '3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >> endobj',
            '4 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Courier >> endobj',
            '5 0 obj << /Length '.strlen($content)." >> stream\n{$content}\nendstream endobj",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $object) {
            $offsets[] = strlen($pdf);
            $pdf .= $object."\n";
        }

        $xrefAt = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";

        foreach (array_slice($offsets, 1) as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        $pdf .= "trailer << /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xrefAt}\n%%EOF";

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    private function pdfText(string $value): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], mb_substr($value, 0, 120));
    }
}
