@extends('layouts.app', ['title' => 'Dashboard'])

@section('content')
<div class="space-y-5">
    <x-page-header title="Dashboard" description="Today's operational snapshot." />

    {{-- KPI cards --}}
    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <x-card>
            <p class="text-xs font-semibold uppercase tracking-widest text-slate-400 dark:text-slate-500">Today's Sales</p>
            <p class="mt-2 font-mono text-2xl font-semibold tabular-nums text-slate-900 dark:text-white">
                PKR {{ number_format($dailySales->total_amount ?? 0, 2) }}
            </p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $dailySales->transaction_count ?? 0 }} transactions</p>
            @if($todayReturns > 0)
                <p class="mt-0.5 text-xs font-medium text-amber-600 dark:text-amber-400">↩ PKR {{ number_format($todayReturns, 2) }} returned</p>
            @endif
        </x-card>

        <x-card>
            <p class="text-xs font-semibold uppercase tracking-widest text-slate-400 dark:text-slate-500">Low Stock SKUs</p>
            <p class="mt-2 font-mono text-2xl font-semibold tabular-nums {{ $lowStockCount > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-slate-900 dark:text-white' }}">
                {{ $lowStockCount }}
            </p>
            <p class="mt-1 text-xs">
                @if($lowStockCount > 0)
                    <a href="{{ route('inventory.index', ['low_stock' => 1]) }}"
                       class="font-medium text-amber-600 hover:underline dark:text-amber-400">View items →</a>
                @else
                    <span class="text-emerald-600 dark:text-emerald-400">All stocked</span>
                @endif
            </p>
        </x-card>

        <x-card>
            <p class="text-xs font-semibold uppercase tracking-widest text-slate-400 dark:text-slate-500">Out of Stock</p>
            <p class="mt-2 font-mono text-2xl font-semibold tabular-nums {{ $outOfStockCount > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-900 dark:text-white' }}">
                {{ $outOfStockCount }}
            </p>
            <p class="mt-1 text-xs">
                @if($outOfStockCount > 0)
                    <a href="{{ route('inventory.index', ['out_of_stock' => 1]) }}"
                       class="font-medium text-rose-600 hover:underline dark:text-rose-400">View items →</a>
                @else
                    <span class="text-emerald-600 dark:text-emerald-400">None</span>
                @endif
            </p>
        </x-card>

        <x-card>
            <p class="text-xs font-semibold uppercase tracking-widest text-slate-400 dark:text-slate-500">Open Purchases</p>
            <p class="mt-2 font-mono text-2xl font-semibold tabular-nums text-slate-900 dark:text-white">{{ $openPurchases }}</p>
            <p class="mt-1 text-xs">
                @if(auth()->user()?->hasAnyRole(['admin', 'manager']))
                    <a href="{{ route('purchases.index', ['status' => 'draft']) }}"
                       class="font-medium text-indigo-600 hover:underline dark:text-indigo-400">View drafts →</a>
                @else
                    <span class="text-slate-500 dark:text-slate-400">Pending receipt</span>
                @endif
            </p>
        </x-card>
    </div>

    <div class="grid gap-5 lg:grid-cols-2">

        {{-- Low stock alerts --}}
        @if($lowStockItems->isNotEmpty())
        <x-card padding="none">
            <div class="border-b border-slate-100 px-5 py-3.5 dark:border-slate-800">
                <h3 class="text-xs font-semibold uppercase tracking-widest text-slate-400 dark:text-slate-500">Stock Alerts</h3>
                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Items at or below reorder level</p>
            </div>
            <div class="divide-y divide-slate-100 dark:divide-slate-800">
                @foreach($lowStockItems as $item)
                <div class="flex items-center justify-between px-5 py-3">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium text-slate-900 dark:text-slate-100">{{ $item->product->name }}</p>
                        <p class="font-mono text-xs text-slate-400 dark:text-slate-500">{{ $item->product->sku }}</p>
                    </div>
                    <div class="ml-4 flex-none text-right">
                        @if((float)$item->quantity_on_hand <= 0)
                            <span class="inline-flex items-center rounded-full bg-rose-50 px-2 py-0.5 font-mono text-xs font-medium text-rose-700 ring-1 ring-inset ring-rose-600/20 dark:bg-rose-900/30 dark:text-rose-300 dark:ring-rose-500/30">
                                Out of stock
                            </span>
                        @else
                            <span class="inline-flex items-center rounded-full bg-amber-50 px-2 py-0.5 font-mono text-xs font-medium text-amber-700 ring-1 ring-inset ring-amber-600/20 dark:bg-amber-900/30 dark:text-amber-300 dark:ring-amber-500/30">
                                {{ $item->quantity_on_hand }} {{ $item->product->base_unit }}
                            </span>
                            <p class="mt-0.5 text-xs text-slate-400 dark:text-slate-500">Reorder at {{ $item->reorder_level }}</p>
                        @endif
                    </div>
                </div>
                @endforeach
            </div>
            @if(auth()->user()?->hasAnyRole(['admin', 'manager']))
            <div class="border-t border-slate-100 px-5 py-3 dark:border-slate-800">
                <a href="{{ route('inventory.index') }}"
                   class="text-xs font-medium text-indigo-600 hover:underline dark:text-indigo-400">
                    View full inventory →
                </a>
            </div>
            @endif
        </x-card>
        @endif

        {{-- Recent sales --}}
        <x-card padding="none">
            <div class="border-b border-slate-100 px-5 py-3.5 dark:border-slate-800">
                <h3 class="text-xs font-semibold uppercase tracking-widest text-slate-400 dark:text-slate-500">Recent Sales</h3>
            </div>
            @if($recentSales->isEmpty())
                <div class="p-5">
                    <x-empty-state icon="shoppingCart" title="No sales today" description="Sales will appear here once recorded." />
                </div>
            @else
                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach($recentSales as $sale)
                    <div class="flex items-center justify-between px-5 py-3">
                        <div class="min-w-0">
                            <p class="font-mono text-sm font-medium text-slate-900 dark:text-slate-100">{{ $sale->reference }}</p>
                            <p class="text-xs text-slate-400 dark:text-slate-500">
                                {{ $sale->cashier?->name ?? 'Unknown' }}
                                · {{ $sale->sold_at?->format('H:i') }}
                            </p>
                        </div>
                        <span class="ml-4 flex-none font-mono text-sm font-semibold tabular-nums text-slate-900 dark:text-slate-100">
                            PKR {{ number_format($sale->total, 2) }}
                        </span>
                    </div>
                    @endforeach
                </div>
                <div class="border-t border-slate-100 px-5 py-3 dark:border-slate-800">
                    <a href="{{ route('pos.index') }}"
                       class="text-xs font-medium text-indigo-600 hover:underline dark:text-indigo-400">
                        Go to POS →
                    </a>
                </div>
            @endif
        </x-card>

    </div>
</div>
@endsection
