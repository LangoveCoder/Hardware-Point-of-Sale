@extends('layouts.app', ['title' => 'Inventory Report'])

@section('content')
<div class="space-y-6">

    <x-page-header title="Inventory Report">
        <x-slot:actions>
            <a href="{{ route('reports.inventory.print', request()->query()) }}" target="_blank"
               class="inline-flex h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                Print
            </a>
            <a href="{{ route('reports.inventory.csv', request()->query()) }}"
               class="inline-flex h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                CSV
            </a>
            <a href="{{ route('reports.inventory.pdf', request()->query()) }}"
               class="inline-flex h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                PDF
            </a>
            <x-button variant="secondary" href="{{ route('reports.index') }}">← Reports</x-button>
        </x-slot:actions>
    </x-page-header>

    {{-- KPI cards --}}
    <div class="grid gap-4 sm:grid-cols-3">
        <x-card title="Total Stock Value">
            <p class="text-2xl font-bold text-slate-900 dark:text-white">PKR {{ number_format($totalStockValue, 2) }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">At cost price</p>
        </x-card>
        <x-card title="Low Stock SKUs">
            <p class="text-2xl font-bold {{ $lowStockCount > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-slate-900 dark:text-white' }}">
                {{ $lowStockCount }}
            </p>
        </x-card>
        <x-card title="Out of Stock SKUs">
            <p class="text-2xl font-bold {{ $outOfStockCount > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-900 dark:text-white' }}">
                {{ $outOfStockCount }}
            </p>
        </x-card>
    </div>

    {{-- Full inventory table --}}
    <x-card title="Stock Levels" padding="none">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-slate-100 text-left dark:border-slate-800">
                        <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Product</th>
                        <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Category</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">On Hand</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Reorder At</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Cost Price</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Stock Value</th>
                        <th class="px-5 py-3 text-center text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach($items as $item)
                    @php
                        $qty = (float) $item->quantity_on_hand;
                        $cost = (float) $item->cost_price;
                        $reorder = (float) $item->reorder_level;
                        $isOut = $qty <= 0;
                        $isLow = !$isOut && $qty <= $reorder;
                        $stockValue = $qty * $cost;
                    @endphp
                    <tr class="transition-colors hover:bg-slate-50/70 dark:hover:bg-slate-800/50">
                        <td class="px-5 py-3">
                            <p class="font-medium text-slate-900 dark:text-slate-100">{{ $item->product_name }}</p>
                            <p class="font-mono text-xs text-slate-500 dark:text-slate-400">{{ $item->sku }}</p>
                        </td>
                        <td class="px-5 py-3 text-slate-600 dark:text-slate-400">{{ $item->category_name ?? '—' }}</td>
                        <td class="px-5 py-3 text-right font-semibold
                            {{ $isOut ? 'text-rose-600 dark:text-rose-400' : ($isLow ? 'text-amber-600 dark:text-amber-400' : 'text-slate-900 dark:text-slate-100') }}">
                            {{ $item->quantity_on_hand }}
                            <span class="text-xs font-normal text-slate-400 dark:text-slate-500">{{ $item->base_unit }}</span>
                        </td>
                        <td class="px-5 py-3 text-right text-slate-600 dark:text-slate-400">
                            {{ $item->reorder_level }}
                            <span class="text-xs text-slate-400 dark:text-slate-500">{{ $item->base_unit }}</span>
                        </td>
                        <td class="px-5 py-3 text-right text-slate-600 dark:text-slate-400">
                            PKR {{ number_format($cost, 2) }}
                        </td>
                        <td class="px-5 py-3 text-right font-medium text-slate-900 dark:text-slate-100">
                            PKR {{ number_format($stockValue, 2) }}
                        </td>
                        <td class="px-5 py-3 text-center">
                            @if($isOut)
                                <span class="inline-flex items-center rounded-full bg-rose-50 px-2 py-0.5 text-xs font-semibold text-rose-700 ring-1 ring-inset ring-rose-600/20 dark:bg-rose-900/30 dark:text-rose-300 dark:ring-rose-500/30">Out</span>
                            @elseif($isLow)
                                <span class="inline-flex items-center rounded-full bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-700 ring-1 ring-inset ring-amber-600/20 dark:bg-amber-900/30 dark:text-amber-300 dark:ring-amber-500/30">Low</span>
                            @else
                                <span class="inline-flex items-center rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/20 dark:bg-emerald-900/30 dark:text-emerald-300 dark:ring-emerald-500/30">OK</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="border-t border-slate-100 bg-slate-50/50 dark:border-slate-800 dark:bg-slate-800/30">
                        <td colspan="5" class="px-5 py-3 text-right text-sm font-semibold text-slate-700 dark:text-slate-300">
                            Total Stock Value
                        </td>
                        <td class="px-5 py-3 text-right text-base font-bold text-slate-900 dark:text-white">
                            PKR {{ number_format($totalStockValue, 2) }}
                        </td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </x-card>

</div>
@endsection
