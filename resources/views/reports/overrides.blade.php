@extends('layouts.app', ['title' => 'Price Override Audit'])

@section('content')
<div class="space-y-6">

    <x-page-header title="Price Override Audit Report">
        <x-slot:actions>
            <a href="{{ route('reports.overrides.csv', request()->query()) }}"
               class="inline-flex h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                CSV
            </a>
            <a href="{{ route('reports.overrides.pdf', request()->query()) }}"
               class="inline-flex h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                PDF
            </a>
            <x-button variant="secondary" href="{{ route('reports.index') }}">← Reports</x-button>
        </x-slot:actions>
    </x-page-header>

    {{-- Date filter --}}
    <form method="GET" action="{{ route('reports.overrides') }}" class="flex flex-wrap items-end gap-3">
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

    {{-- Summary cards --}}
    <div class="grid gap-4 sm:grid-cols-3">
        <x-card title="Total Overrides">
            <p class="text-2xl font-bold text-slate-900 dark:text-white">{{ $summary->override_count }}</p>
        </x-card>
        <x-card title="Total Discount Given">
            <p class="text-2xl font-bold text-rose-600 dark:text-rose-400">PKR {{ number_format($summary->total_discount, 2) }}</p>
        </x-card>
        <x-card title="Avg Discount %">
            <p class="text-2xl font-bold text-amber-600 dark:text-amber-400">{{ number_format($summary->avg_discount_pct, 1) }}%</p>
        </x-card>
    </div>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_16rem]">

        {{-- Override detail table --}}
        <x-card title="Override Detail" padding="none">
            @if($overrides->isEmpty())
                <div class="p-5">
                    <x-empty-state icon="exclamationTriangle" title="No overrides in this period" />
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-slate-100 text-left dark:border-slate-800">
                                <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Date</th>
                                <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Sale</th>
                                <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Product</th>
                                <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Original</th>
                                <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Override</th>
                                <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Discount</th>
                                <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">By</th>
                                <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Reason</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach($overrides as $override)
                            <tr class="transition-colors hover:bg-slate-50/70 dark:hover:bg-slate-800/50">
                                <td class="whitespace-nowrap px-5 py-3 text-slate-600 dark:text-slate-400">
                                    {{ \Carbon\Carbon::parse($override->overridden_at)->format('d M H:i') }}
                                </td>
                                <td class="px-5 py-3 font-mono text-xs text-slate-600 dark:text-slate-400">
                                    {{ $override->sale_reference }}
                                </td>
                                <td class="px-5 py-3 text-slate-700 dark:text-slate-300">
                                    {{ $override->product_name ?? '—' }}
                                </td>
                                <td class="px-5 py-3 text-right text-slate-600 dark:text-slate-400">
                                    PKR {{ number_format($override->original_price, 2) }}
                                </td>
                                <td class="px-5 py-3 text-right font-medium text-slate-900 dark:text-slate-100">
                                    PKR {{ number_format($override->override_price, 2) }}
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <span class="font-medium text-rose-600 dark:text-rose-400">
                                        PKR {{ number_format($override->discount_amount, 2) }}
                                    </span>
                                    <span class="text-xs text-slate-400 dark:text-slate-500">
                                        ({{ number_format($override->discount_percent, 1) }}%)
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-slate-700 dark:text-slate-300">{{ $override->actor_name }}</td>
                                <td class="max-w-xs truncate px-5 py-3 text-slate-500 dark:text-slate-400">
                                    {{ $override->reason ?? '—' }}
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-slate-100 px-5 py-3 dark:border-slate-800">
                    {{ $overrides->withQueryString()->links() }}
                </div>
            @endif
        </x-card>

        {{-- By user summary --}}
        <x-card title="By User">
            @if($byUser->isEmpty())
                <p class="text-sm text-slate-500 dark:text-slate-400">No data.</p>
            @else
                <div class="space-y-3">
                    @foreach($byUser as $user)
                    <div class="rounded-lg bg-slate-50 px-3 py-2 dark:bg-slate-800/50">
                        <p class="text-sm font-medium text-slate-900 dark:text-slate-100">{{ $user->name }}</p>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            {{ $user->count }} override{{ $user->count !== 1 ? 's' : '' }}
                            · PKR {{ number_format($user->total_discount, 2) }} total discount
                        </p>
                    </div>
                    @endforeach
                </div>
            @endif
        </x-card>

    </div>
</div>
@endsection
