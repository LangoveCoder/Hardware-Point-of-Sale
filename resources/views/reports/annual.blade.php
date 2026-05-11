@extends('layouts.app', ['title' => 'Annual Summary ' . $year])

@section('content')
<div class="space-y-6">
    <x-page-header title="Annual Summary" description="P&amp;L and Zakat account for {{ $year }}.">
        <x-slot:actions>
            <x-button variant="secondary" href="{{ route('reports.index') }}">← Reports</x-button>
            {{-- Year selector --}}
            <form method="GET" class="flex items-center gap-1">
                <select name="year" onchange="this.form.submit()"
                        class="h-9 rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    @for($y = now()->year; $y >= now()->year - 5; $y--)
                        <option value="{{ $y }}" {{ $y == $year ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
            </form>
        </x-slot:actions>
    </x-page-header>

    {{-- P&L summary --}}
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <x-card>
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Gross Revenue</p>
            <p class="mt-1 font-mono text-2xl font-bold tabular-nums text-emerald-600 dark:text-emerald-400">PKR {{ number_format($grossRevenue, 2) }}</p>
            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Total posted sales</p>
        </x-card>
        <x-card>
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Returns</p>
            <p class="mt-1 font-mono text-2xl font-bold tabular-nums text-amber-600 dark:text-amber-400">PKR {{ number_format($yearReturns, 2) }}</p>
            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Refunds paid out this year</p>
        </x-card>
        <x-card>
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Net Revenue</p>
            <p class="mt-1 font-mono text-2xl font-bold tabular-nums text-emerald-700 dark:text-emerald-300">PKR {{ number_format($revenue, 2) }}</p>
            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Gross revenue − returns</p>
        </x-card>
        <x-card>
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Purchases (COGS)</p>
            <p class="mt-1 font-mono text-2xl font-bold tabular-nums text-rose-600 dark:text-rose-400">PKR {{ number_format($cogsPurchased, 2) }}</p>
            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Inventory bought this year</p>
        </x-card>
        <x-card>
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Gross Profit</p>
            <p class="mt-1 font-mono text-2xl font-bold tabular-nums {{ $grossProfit >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                PKR {{ number_format($grossProfit, 2) }}
            </p>
            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Net revenue − purchases</p>
        </x-card>
        <x-card>
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Total Expenses</p>
            <p class="mt-1 font-mono text-2xl font-bold tabular-nums text-amber-600 dark:text-amber-400">PKR {{ number_format($totalExpenses, 2) }}</p>
            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">All expense categories</p>
        </x-card>
        <x-card class="sm:col-span-2">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Net Profit</p>
            <p class="mt-1 font-mono text-3xl font-bold tabular-nums {{ $netProfit >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                PKR {{ number_format($netProfit, 2) }}
            </p>
            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Gross profit − operating expenses</p>
        </x-card>
    </div>

    <div class="grid gap-4 lg:grid-cols-2">

        {{-- Monthly breakdown --}}
        <x-card padding="none">
            <div class="border-b border-slate-100 px-5 py-3.5 dark:border-slate-800">
                <h3 class="text-xs font-semibold uppercase tracking-widest text-slate-400 dark:text-slate-500">Monthly Revenue</h3>
            </div>
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-slate-100 text-left dark:border-slate-800">
                        <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Month</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Sales</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Revenue</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach(range(1, 12) as $m)
                    @php $row = $monthlyRevenue[$m] ?? null; @endphp
                    <tr class="transition-colors hover:bg-slate-50/70 dark:hover:bg-slate-800/50">
                        <td class="px-5 py-2.5 text-slate-700 dark:text-slate-300">
                            {{ \Carbon\Carbon::create($year, $m, 1)->format('F') }}
                        </td>
                        <td class="px-5 py-2.5 text-right tabular-nums text-slate-500 dark:text-slate-400">
                            {{ $row?->tx_count ?? 0 }}
                        </td>
                        <td class="px-5 py-2.5 text-right font-mono tabular-nums {{ ($row?->total ?? 0) > 0 ? 'font-semibold text-slate-900 dark:text-slate-100' : 'text-slate-400 dark:text-slate-600' }}">
                            PKR {{ number_format($row?->total ?? 0, 2) }}
                        </td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="border-t border-slate-100 bg-slate-50/50 dark:border-slate-800 dark:bg-slate-800/30">
                        <td class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Gross Total</td>
                        <td></td>
                        <td class="px-5 py-3 text-right font-mono font-bold tabular-nums text-slate-600 dark:text-slate-400">
                            PKR {{ number_format($grossRevenue, 2) }}
                        </td>
                    </tr>
                    @if($yearReturns > 0)
                    <tr class="bg-slate-50/50 dark:bg-slate-800/30">
                        <td class="px-5 py-2 text-xs font-semibold uppercase tracking-wider text-amber-600 dark:text-amber-400">Returns</td>
                        <td></td>
                        <td class="px-5 py-2 text-right font-mono font-bold tabular-nums text-amber-600 dark:text-amber-400">
                            − PKR {{ number_format($yearReturns, 2) }}
                        </td>
                    </tr>
                    <tr class="border-t border-slate-100 bg-slate-50/50 dark:border-slate-800 dark:bg-slate-800/30">
                        <td class="px-5 py-2 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Net Total</td>
                        <td></td>
                        <td class="px-5 py-2 text-right font-mono font-bold tabular-nums text-emerald-600 dark:text-emerald-400">
                            PKR {{ number_format($revenue, 2) }}
                        </td>
                    </tr>
                    @endif
                </tfoot>
            </table>
        </x-card>

        <div class="space-y-4">
            {{-- Expenses by category --}}
            <x-card padding="none">
                <div class="border-b border-slate-100 px-5 py-3.5 dark:border-slate-800">
                    <h3 class="text-xs font-semibold uppercase tracking-widest text-slate-400 dark:text-slate-500">Expenses Breakdown</h3>
                </div>
                @if($expensesByCategory->isEmpty())
                    <div class="p-5">
                        <p class="text-sm text-slate-400 dark:text-slate-500">No expenses recorded for {{ $year }}.</p>
                    </div>
                @else
                    <table class="w-full text-sm">
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach($categories as $key => $label)
                            @if(($expensesByCategory[$key] ?? 0) > 0)
                            <tr class="transition-colors hover:bg-slate-50/70 dark:hover:bg-slate-800/50">
                                <td class="px-5 py-3 text-slate-700 dark:text-slate-300">{{ $label }}</td>
                                <td class="px-5 py-3 text-right font-mono tabular-nums text-slate-900 dark:text-slate-100">
                                    PKR {{ number_format($expensesByCategory[$key], 2) }}
                                </td>
                            </tr>
                            @endif
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="border-t border-slate-100 bg-slate-50/50 dark:border-slate-800 dark:bg-slate-800/30">
                                <td class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total</td>
                                <td class="px-5 py-3 text-right font-mono font-bold tabular-nums text-amber-600 dark:text-amber-400">
                                    PKR {{ number_format($totalExpenses, 2) }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                @endif
            </x-card>

            {{-- Zakat account --}}
            <x-card>
                <h3 class="mb-4 text-sm font-semibold text-slate-900 dark:text-white">Zakat Account</h3>
                <div class="space-y-2.5 text-sm">
                    <div class="flex justify-between">
                        <span class="text-slate-600 dark:text-slate-400">Inventory Value (current)</span>
                        <span class="font-mono tabular-nums text-slate-900 dark:text-slate-100">PKR {{ number_format($inventoryValue, 2) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-600 dark:text-slate-400">Customer Receivables</span>
                        <span class="font-mono tabular-nums text-slate-900 dark:text-slate-100">PKR {{ number_format($receivables, 2) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-600 dark:text-slate-400">Outstanding Payables</span>
                        <span class="font-mono tabular-nums text-rose-600 dark:text-rose-400">- PKR {{ number_format($payables, 2) }}</span>
                    </div>
                    <div class="flex justify-between border-t border-slate-200 pt-2 dark:border-slate-700">
                        <span class="font-semibold text-slate-700 dark:text-slate-300">Zakatable Assets</span>
                        <span class="font-mono font-semibold tabular-nums text-slate-900 dark:text-white">PKR {{ number_format($zakatBase, 2) }}</span>
                    </div>
                    <div class="flex justify-between rounded-xl border border-indigo-200/70 bg-indigo-50 px-3 py-2.5 dark:border-indigo-700/40 dark:bg-indigo-900/20">
                        <span class="font-bold text-indigo-800 dark:text-indigo-200">Zakat Due (2.5%)</span>
                        <span class="font-mono font-bold tabular-nums text-indigo-700 dark:text-indigo-300">PKR {{ number_format($zakatDue, 2) }}</span>
                    </div>
                    <p class="text-xs text-slate-400 dark:text-slate-500">
                        Snapshot at report generation time. Zakat applies when assets held for one lunar year (hawl) exceed nisab.
                    </p>
                </div>
            </x-card>
        </div>
    </div>
</div>
@endsection
