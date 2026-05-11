@extends('layouts.app', ['title' => 'Damage Report'])

@section('content')
<div class="space-y-6">
    <x-page-header title="Damage Report" description="Inventory write-offs due to damaged or lost stock.">
        <x-slot:actions>
            <x-button variant="secondary" href="{{ route('reports.index') }}">← Reports</x-button>
        </x-slot:actions>
    </x-page-header>

    {{-- Date filter --}}
    <x-card>
        <form method="GET" class="flex flex-wrap items-end gap-3">
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">From</label>
                <input type="date" name="from" value="{{ $from->toDateString() }}"
                       class="h-9 rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">To</label>
                <input type="date" name="to" value="{{ $to->toDateString() }}"
                       class="h-9 rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
            </div>
            <x-button variant="secondary" type="submit">Apply</x-button>
        </form>
    </x-card>

    {{-- KPI cards --}}
    <div class="grid gap-4 sm:grid-cols-3">
        <x-card>
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Incidents</p>
            <p class="mt-1 text-2xl font-bold text-slate-900 dark:text-white">{{ number_format($summary->incident_count ?? 0) }}</p>
            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Damage write-offs logged</p>
        </x-card>
        <x-card>
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Qty Lost</p>
            <p class="mt-1 text-2xl font-bold text-slate-900 dark:text-white">{{ number_format($summary->total_qty_lost ?? 0, 3) }}</p>
            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Total units written off</p>
        </x-card>
        <x-card>
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Est. Loss Value</p>
            <p class="mt-1 font-mono text-2xl font-bold tabular-nums text-rose-600 dark:text-rose-400">
                PKR {{ number_format($summary->estimated_loss_value ?? 0, 2) }}
            </p>
            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">At cost price</p>
        </x-card>
    </div>

    {{-- By product --}}
    @if($byProduct->isNotEmpty())
    <x-card padding="none">
        <div class="border-b border-slate-100 px-5 py-3.5 dark:border-slate-800">
            <h3 class="text-xs font-semibold uppercase tracking-widest text-slate-400 dark:text-slate-500">By Product</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-slate-100 text-left dark:border-slate-800">
                        <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Product</th>
                        <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">SKU</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Incidents</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Qty Lost</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Est. Loss</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach($byProduct as $row)
                    <tr class="transition-colors hover:bg-slate-50/70 dark:hover:bg-slate-800/50">
                        <td class="px-5 py-3 font-medium text-slate-900 dark:text-slate-100">{{ $row->product_name }}</td>
                        <td class="px-5 py-3 font-mono text-xs text-slate-500 dark:text-slate-400">{{ $row->sku }}</td>
                        <td class="px-5 py-3 text-right tabular-nums text-slate-700 dark:text-slate-300">{{ $row->incident_count }}</td>
                        <td class="px-5 py-3 text-right font-mono tabular-nums text-slate-700 dark:text-slate-300">
                            {{ number_format($row->total_qty_lost, 3) }} {{ $row->base_unit }}
                        </td>
                        <td class="px-5 py-3 text-right font-mono font-semibold tabular-nums text-rose-600 dark:text-rose-400">
                            PKR {{ number_format($row->estimated_loss_value, 2) }}
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-card>
    @endif

    {{-- Movement log --}}
    <x-card padding="none">
        <div class="border-b border-slate-100 px-5 py-3.5 dark:border-slate-800">
            <h3 class="text-xs font-semibold uppercase tracking-widest text-slate-400 dark:text-slate-500">All Damage Entries</h3>
        </div>

        @if($movements->isEmpty())
            <div class="p-6">
                <x-empty-state icon="checkCircle" title="No damage recorded" description="No damage write-offs found in this date range." />
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-100 text-left dark:border-slate-800">
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Date</th>
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Product</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Qty Lost</th>
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Reason</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($movements as $m)
                        <tr class="transition-colors hover:bg-slate-50/70 dark:hover:bg-slate-800/50">
                            <td class="px-5 py-3 text-xs text-slate-500 dark:text-slate-400">
                                {{ \Carbon\Carbon::parse($m->created_at)->setTimezone('Asia/Karachi')->format('d M Y, h:i A') }}
                            </td>
                            <td class="px-5 py-3">
                                <p class="font-medium text-slate-900 dark:text-slate-100">{{ $m->product_name }}</p>
                                <p class="text-xs text-slate-400 dark:text-slate-500">{{ $m->sku }}</p>
                            </td>
                            <td class="px-5 py-3 text-right font-mono font-semibold tabular-nums text-rose-600 dark:text-rose-400">
                                {{ number_format(abs($m->quantity_delta), 3) }} {{ $m->base_unit }}
                            </td>
                            <td class="px-5 py-3 text-slate-600 dark:text-slate-400">{{ $m->reason ?? '—' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-5 py-3 dark:border-slate-800">
                {{ $movements->links() }}
            </div>
        @endif
    </x-card>
</div>
@endsection
