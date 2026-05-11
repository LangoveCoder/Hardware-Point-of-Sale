@extends('layouts.app', ['title' => 'Expenses'])

@section('content')
<div class="space-y-6">
    <x-page-header title="Expenses" description="Track personal withdrawals, business investments, and operational costs.">
        <x-slot:actions>
            {{-- Month navigation --}}
            @php
                $prevMonth = \Carbon\Carbon::create($year, $month, 1)->subMonth();
                $nextMonth = \Carbon\Carbon::create($year, $month, 1)->addMonth();
            @endphp
            <a href="{{ route('expenses.index', ['month' => $prevMonth->month, 'year' => $prevMonth->year]) }}"
               class="inline-flex h-9 items-center rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">←</a>
            <span class="inline-flex h-9 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                {{ $from->format('M Y') }}
            </span>
            <a href="{{ route('expenses.index', ['month' => $nextMonth->month, 'year' => $nextMonth->year]) }}"
               class="inline-flex h-9 items-center rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">→</a>
        </x-slot:actions>
    </x-page-header>

    @if(session('success'))
        <x-alert type="success">{{ session('success') }}</x-alert>
    @endif

    {{-- Add expense form --}}
    <x-card>
        <h3 class="mb-4 text-sm font-semibold text-slate-900 dark:text-white">Add Expense</h3>
        <form method="POST" action="{{ route('expenses.store') }}" class="flex flex-wrap gap-3">
            @csrf
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">Date</label>
                <input type="date" name="entry_date" value="{{ old('entry_date', date('Y-m-d')) }}" required
                       class="h-9 rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">Category</label>
                <select name="category" required
                        class="h-9 rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    @foreach($categories as $key => $label)
                        <option value="{{ $key }}" {{ old('category') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">Amount (PKR)</label>
                <input type="number" name="amount" min="0.01" step="0.01" placeholder="0.00" required value="{{ old('amount') }}"
                       class="h-9 w-36 rounded-lg border border-slate-200 bg-white px-3 font-mono text-sm text-slate-900 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div class="flex-1" style="min-width:220px">
                <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">Description</label>
                <input type="text" name="description" placeholder="e.g. Rent, electricity, personal withdrawal…" required value="{{ old('description') }}"
                       class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </div>
            <div class="flex items-end">
                <button type="submit"
                        class="h-9 rounded-lg bg-indigo-600 px-4 text-sm font-semibold text-white hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-600">
                    Add
                </button>
            </div>
        </form>
        @if($errors->any())
            <div class="mt-3 text-xs text-rose-600 dark:text-rose-400">{{ $errors->first() }}</div>
        @endif
    </x-card>

    <div class="grid gap-4 lg:grid-cols-[1fr_18rem]">

        {{-- Entries table --}}
        <x-card padding="none">
            @if($entries->isEmpty())
                <div class="p-6">
                    <x-empty-state icon="chartBar" title="No expenses this month" description="Add your first expense above." />
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-slate-100 text-left dark:border-slate-800">
                                <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Date</th>
                                <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Category</th>
                                <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Description</th>
                                <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Amount</th>
                                <th class="px-5 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach($entries as $entry)
                            @php
                                $categoryColors = [
                                    'personal'    => 'bg-rose-50 text-rose-700 ring-rose-600/20 dark:bg-rose-900/30 dark:text-rose-300 dark:ring-rose-500/30',
                                    'investment'  => 'bg-indigo-50 text-indigo-700 ring-indigo-600/20 dark:bg-indigo-900/30 dark:text-indigo-300 dark:ring-indigo-500/30',
                                    'operational' => 'bg-amber-50 text-amber-700 ring-amber-600/20 dark:bg-amber-900/30 dark:text-amber-300 dark:ring-amber-500/30',
                                    'other'       => 'bg-slate-50 text-slate-600 ring-slate-500/20 dark:bg-slate-800 dark:text-slate-400 dark:ring-slate-600/30',
                                ];
                            @endphp
                            <tr class="transition-colors hover:bg-slate-50/70 dark:hover:bg-slate-800/50">
                                <td class="px-5 py-3 text-xs text-slate-500 dark:text-slate-400">
                                    {{ \Carbon\Carbon::parse($entry->entry_date)->format('d M') }}
                                </td>
                                <td class="px-5 py-3">
                                    <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $categoryColors[$entry->category] ?? $categoryColors['other'] }}">
                                        {{ $categories[$entry->category] ?? ucfirst($entry->category) }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-slate-700 dark:text-slate-300">{{ $entry->description }}</td>
                                <td class="px-5 py-3 text-right font-mono font-semibold tabular-nums text-slate-900 dark:text-slate-100">
                                    PKR {{ number_format($entry->amount, 2) }}
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <form method="POST" action="{{ route('expenses.destroy', $entry->id) }}"
                                          onsubmit="return confirm('Delete this entry?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-xs text-slate-400 hover:text-rose-600 dark:hover:text-rose-400">Delete</button>
                                    </form>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="border-t border-slate-100 bg-slate-50/50 dark:border-slate-800 dark:bg-slate-800/30">
                                <td colspan="3" class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total Expenses</td>
                                <td class="px-5 py-3 text-right font-mono font-bold tabular-nums text-slate-900 dark:text-white">
                                    PKR {{ number_format($totalExpenses, 2) }}
                                </td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endif
        </x-card>

        {{-- Monthly summary sidebar --}}
        <div class="space-y-4">
            <x-card>
                <h3 class="mb-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">{{ $from->format('M Y') }} Summary</h3>
                <div class="space-y-3">
                    <div class="flex justify-between text-sm">
                        <span class="text-slate-600 dark:text-slate-400">Sales Revenue</span>
                        <span class="font-mono font-semibold tabular-nums text-emerald-600 dark:text-emerald-400">PKR {{ number_format($monthRevenue, 2) }}</span>
                    </div>
                    <div class="border-t border-slate-100 pt-2 dark:border-slate-800">
                        @php $categoryColors = [
                            'personal'    => 'text-rose-600 dark:text-rose-400',
                            'investment'  => 'text-indigo-600 dark:text-indigo-400',
                            'operational' => 'text-amber-600 dark:text-amber-400',
                            'other'       => 'text-slate-600 dark:text-slate-400',
                        ]; @endphp
                        @foreach($categories as $key => $label)
                        @if(isset($byCategory[$key]) && $byCategory[$key] > 0)
                        <div class="flex justify-between py-1 text-sm">
                            <span class="text-slate-500 dark:text-slate-400">{{ $label }}</span>
                            <span class="font-mono tabular-nums {{ $categoryColors[$key] ?? '' }}">- PKR {{ number_format($byCategory[$key], 2) }}</span>
                        </div>
                        @endif
                        @endforeach
                    </div>
                    <div class="border-t border-slate-200 pt-2 dark:border-slate-700">
                        <div class="flex justify-between text-sm font-bold">
                            <span class="text-slate-900 dark:text-white">Net</span>
                            @php $net = $monthRevenue - $totalExpenses; @endphp
                            <span class="font-mono tabular-nums {{ $net >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                PKR {{ number_format($net, 2) }}
                            </span>
                        </div>
                    </div>
                </div>
            </x-card>
        </div>

    </div>
</div>
@endsection
