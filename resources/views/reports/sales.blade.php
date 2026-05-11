@extends('layouts.app', ['title' => 'Sales Report'])

@section('content')
<div class="space-y-6">

    <x-page-header title="Daily Sales Report">
        <x-slot:actions>
            <a href="{{ route('reports.sales.print', request()->query()) }}" target="_blank"
               class="inline-flex h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                Print
            </a>
            <a href="{{ route('reports.sales.csv', request()->query()) }}"
               class="inline-flex h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                CSV
            </a>
            <a href="{{ route('reports.sales.pdf', request()->query()) }}"
               class="inline-flex h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                PDF
            </a>
            <x-button variant="secondary" href="{{ route('reports.index') }}">← Reports</x-button>
        </x-slot:actions>
    </x-page-header>

    {{-- Date filter --}}
    <form method="GET" action="{{ route('reports.sales') }}" class="flex flex-wrap items-end gap-3">
        <div>
            <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">From</label>
            <input type="date" name="from" value="{{ $from->toDateString() }}"
                   class="h-9 rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-700 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">To</label>
            <input type="date" name="to" value="{{ $to->toDateString() }}"
                   class="h-9 rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-700 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
        </div>
        <button type="submit"
                class="inline-flex h-9 items-center gap-2 rounded-lg bg-indigo-600 px-4 text-sm font-medium text-white hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-600">
            Apply
        </button>
    </form>

    {{-- KPI cards --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <x-card title="Gross Revenue">
            <p class="text-2xl font-bold text-slate-900 dark:text-white">PKR {{ number_format($summary->total_revenue, 2) }}</p>
        </x-card>
        <x-card title="Total Returns">
            <p class="text-2xl font-bold text-amber-600 dark:text-amber-400">PKR {{ number_format($totalReturns, 2) }}</p>
        </x-card>
        <x-card title="Net Revenue">
            <p class="text-2xl font-bold text-emerald-700 dark:text-emerald-400">PKR {{ number_format($netRevenue, 2) }}</p>
        </x-card>
    </div>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <x-card title="Transactions">
            <p class="text-2xl font-bold text-slate-900 dark:text-white">{{ $summary->transaction_count }}</p>
        </x-card>
        <x-card title="Avg Basket">
            <p class="text-2xl font-bold text-slate-900 dark:text-white">PKR {{ number_format($summary->avg_basket, 2) }}</p>
        </x-card>
        <x-card title="Total Discount">
            <p class="text-2xl font-bold text-rose-600 dark:text-rose-400">PKR {{ number_format($summary->total_discount, 2) }}</p>
        </x-card>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">

        {{-- Top products --}}
        <x-card title="Top Products by Revenue" padding="none">
            @if($topProducts->isEmpty())
                <div class="p-5"><x-empty-state icon="cube" title="No sales in this period" /></div>
            @else
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-100 text-left dark:border-slate-800">
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Product</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Qty Sold</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Revenue</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($topProducts as $p)
                        <tr class="transition-colors hover:bg-slate-50/70 dark:hover:bg-slate-800/50">
                            <td class="px-5 py-3">
                                <p class="font-medium text-slate-900 dark:text-slate-100">{{ $p->name }}</p>
                                <p class="font-mono text-xs text-slate-500 dark:text-slate-400">{{ $p->sku }}</p>
                            </td>
                            <td class="px-5 py-3 text-right text-slate-600 dark:text-slate-400">
                                {{ number_format($p->total_qty, 2) }} {{ $p->base_unit }}
                            </td>
                            <td class="px-5 py-3 text-right font-semibold text-slate-900 dark:text-slate-100">
                                PKR {{ number_format($p->total_revenue, 2) }}
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </x-card>

        {{-- Payment breakdown + daily trend --}}
        <div class="space-y-4">
            <x-card title="Payment Methods">
                @if($paymentBreakdown->isEmpty())
                    <p class="text-sm text-slate-500 dark:text-slate-400">No data.</p>
                @else
                    <div class="space-y-2">
                        @foreach($paymentBreakdown as $pm)
                        <div class="flex items-center justify-between text-sm">
                            <span class="font-medium text-slate-700 dark:text-slate-300">{{ ucfirst($pm->payment_method) }}</span>
                            <span class="text-slate-900 dark:text-slate-100">
                                {{ $pm->count }} txn · PKR {{ number_format($pm->amount, 2) }}
                            </span>
                        </div>
                        @endforeach
                    </div>
                @endif
            </x-card>

            <x-card title="Daily Breakdown" padding="none">
                @if($dailyBreakdown->isEmpty())
                    <div class="p-4"><p class="text-sm text-slate-500 dark:text-slate-400">No data.</p></div>
                @else
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-slate-100 text-left dark:border-slate-800">
                                <th class="px-4 py-2 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Date</th>
                                <th class="px-4 py-2 text-right text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Txns</th>
                                <th class="px-4 py-2 text-right text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach($dailyBreakdown as $day)
                            <tr class="transition-colors hover:bg-slate-50/70 dark:hover:bg-slate-800/50">
                                <td class="px-4 py-2 text-slate-600 dark:text-slate-400">
                                    {{ \Carbon\Carbon::parse($day->sale_date)->format('d M Y') }}
                                </td>
                                <td class="px-4 py-2 text-right text-slate-600 dark:text-slate-400">{{ $day->transaction_count }}</td>
                                <td class="px-4 py-2 text-right font-medium text-slate-900 dark:text-slate-100">
                                    PKR {{ number_format($day->daily_total, 2) }}
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </x-card>
        </div>

    </div>
</div>
@endsection
