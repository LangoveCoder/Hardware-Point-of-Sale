<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SaleReturn;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $today = now()->toDateString();

        // Daily sales total and count.
        $dailySales = Sale::query()
            ->where('status', 'posted')
            ->whereDate('sold_at', $today)
            ->selectRaw('COALESCE(SUM(total), 0) as total_amount, COUNT(*) as transaction_count')
            ->first();

        // Low stock count (quantity_on_hand <= reorder_level, but > 0).
        $lowStockCount = InventoryItem::query()
            ->join('products', 'inventory_items.product_id', '=', 'products.id')
            ->where('products.is_active', true)
            ->whereRaw('inventory_items.quantity_on_hand <= inventory_items.reorder_level')
            ->where('inventory_items.quantity_on_hand', '>', 0)
            ->count();

        // Out of stock count.
        $outOfStockCount = InventoryItem::query()
            ->join('products', 'inventory_items.product_id', '=', 'products.id')
            ->where('products.is_active', true)
            ->where('inventory_items.quantity_on_hand', '<=', 0)
            ->count();

        // Open (draft) purchases.
        $openPurchases = Purchase::query()
            ->where('status', 'draft')
            ->count();

        // Returns processed today.
        $todayReturns = (float) SaleReturn::query()
            ->whereDate('created_at', $today)
            ->sum('total_refund');

        // Recent sales (last 5).
        $recentSales = Sale::query()
            ->where('status', 'posted')
            ->with('cashier')
            ->latest('sold_at')
            ->limit(5)
            ->get();

        // Low stock items for the alert panel (includes out-of-stock).
        $lowStockItems = InventoryItem::query()
            ->join('products', 'inventory_items.product_id', '=', 'products.id')
            ->where('products.is_active', true)
            ->where(function ($q): void {
                // Out of stock OR at/below reorder level.
                $q->where('inventory_items.quantity_on_hand', '<=', 0)
                  ->orWhereRaw('inventory_items.quantity_on_hand <= inventory_items.reorder_level');
            })
            ->with('product.category')
            ->select('inventory_items.*')
            ->orderBy('inventory_items.quantity_on_hand')
            ->limit(10)
            ->get();

        return view('dashboard', compact(
            'dailySales',
            'todayReturns',
            'lowStockCount',
            'outOfStockCount',
            'openPurchases',
            'recentSales',
            'lowStockItems',
        ));
    }
}
