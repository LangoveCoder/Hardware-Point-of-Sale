@extends('layouts.app', ['title' => $customer->name])

@section('content')
<div class="space-y-6" x-data="{ showPaymentForm: false, showEditForm: false }">

    <x-page-header :title="$customer->name" :description="$customer->phone ?? 'No phone on record'">
        <x-slot:actions>
            <x-button variant="secondary" href="{{ route('customers.index') }}">← Customers</x-button>
            <button type="button" @click="showPaymentForm = !showPaymentForm"
                    class="inline-flex h-9 items-center gap-2 rounded-lg bg-emerald-600 px-4 text-sm font-semibold text-white transition-colors hover:bg-emerald-700 dark:bg-emerald-500 dark:hover:bg-emerald-600">
                Record Payment
            </button>
        </x-slot:actions>
    </x-page-header>

    @if(session('success'))
        <x-alert type="success">{{ session('success') }}</x-alert>
    @endif

    {{-- KPI row --}}
    <div class="grid gap-4 sm:grid-cols-3">
        <x-card>
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Balance Owed</p>
            <p class="mt-1 font-mono text-2xl font-bold tabular-nums {{ $balance > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                PKR {{ number_format(abs($balance), 2) }}
            </p>
            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ $balance > 0 ? 'Outstanding' : ($balance < 0 ? 'Overpaid' : 'Fully settled') }}</p>
        </x-card>
        <x-card>
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Total Billed</p>
            <p class="mt-1 font-mono text-2xl font-bold tabular-nums text-slate-900 dark:text-white">PKR {{ number_format($totalDebit, 2) }}</p>
            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">All credit sales</p>
        </x-card>
        <x-card>
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Total Paid</p>
            <p class="mt-1 font-mono text-2xl font-bold tabular-nums text-slate-900 dark:text-white">PKR {{ number_format($totalCredit, 2) }}</p>
            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Payments received</p>
        </x-card>
    </div>

    {{-- Record payment form --}}
    <div x-show="showPaymentForm" x-cloak>
        <x-card>
            <h3 class="mb-4 text-sm font-semibold text-slate-900 dark:text-white">Record Payment</h3>
            <form method="POST" action="{{ route('customers.payment', $customer->id) }}" class="flex flex-wrap gap-3">
                @csrf
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">Date</label>
                    <input type="date" name="entry_date" value="{{ date('Y-m-d') }}" required
                           class="h-9 rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 transition-colors hover:border-slate-300 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">Amount (PKR)</label>
                    <input type="number" name="amount" min="0.01" step="0.01" placeholder="0.00" required
                           class="h-9 w-40 rounded-lg border border-slate-200 bg-white px-3 font-mono text-sm text-slate-900 transition-colors hover:border-slate-300 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
                <div class="flex-1" style="min-width:200px">
                    <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">Description <span class="font-normal text-slate-400">(optional)</span></label>
                    <input type="text" name="description" placeholder="Cash payment, bank transfer…"
                           class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 transition-colors hover:border-slate-300 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit"
                            class="h-9 rounded-lg bg-emerald-600 px-4 text-sm font-semibold text-white hover:bg-emerald-700 dark:bg-emerald-500 dark:hover:bg-emerald-600">
                        Save
                    </button>
                    <button type="button" @click="showPaymentForm = false"
                            class="h-9 rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                        Cancel
                    </button>
                </div>
            </form>
        </x-card>
    </div>

    {{-- Ledger --}}
    <x-card padding="none">
        <div class="border-b border-slate-100 px-5 py-3.5 dark:border-slate-800">
            <h3 class="text-xs font-semibold uppercase tracking-widest text-slate-400 dark:text-slate-500">Ledger</h3>
        </div>

        @if($entries->isEmpty())
            <div class="p-6">
                <x-empty-state icon="clipboardDocumentList" title="No transactions" description="Credit sales and payments will appear here." />
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-100 text-left dark:border-slate-800">
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Date</th>
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Type</th>
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Description</th>
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Sale Ref</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-rose-400 dark:text-rose-500">Debit</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-emerald-500 dark:text-emerald-400">Credit</th>
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">By</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($entries as $entry)
                        <tr class="transition-colors hover:bg-slate-50/70 dark:hover:bg-slate-800/50">
                            <td class="px-5 py-3 text-xs text-slate-500 dark:text-slate-400">
                                {{ \Carbon\Carbon::parse($entry->entry_date)->setTimezone('Asia/Karachi')->format('d M Y') }}
                            </td>
                            <td class="px-5 py-3">
                                @if($entry->entry_type === 'debit')
                                    <span class="inline-flex items-center rounded-full bg-rose-50 px-2 py-0.5 text-xs font-semibold text-rose-700 ring-1 ring-inset ring-rose-600/20 dark:bg-rose-900/30 dark:text-rose-300 dark:ring-rose-500/30">Sale</span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/20 dark:bg-emerald-900/30 dark:text-emerald-300 dark:ring-emerald-500/30">Payment</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-slate-700 dark:text-slate-300">{{ $entry->description }}</td>
                            <td class="px-5 py-3 font-mono text-xs text-slate-500 dark:text-slate-400">
                                @if($entry->sale)
                                    <a href="{{ route('sales.receipt', $entry->sale_id) }}" class="text-indigo-600 hover:underline dark:text-indigo-400">{{ $entry->sale->reference }}</a>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right font-mono tabular-nums">
                                @if($entry->entry_type === 'debit')
                                    <span class="font-semibold text-rose-600 dark:text-rose-400">{{ number_format($entry->amount, 2) }}</span>
                                @else
                                    <span class="text-slate-300 dark:text-slate-600">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right font-mono tabular-nums">
                                @if($entry->entry_type === 'credit')
                                    <span class="font-semibold text-emerald-600 dark:text-emerald-400">{{ number_format($entry->amount, 2) }}</span>
                                @else
                                    <span class="text-slate-300 dark:text-slate-600">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-xs text-slate-500 dark:text-slate-400">{{ $entry->recorder?->name ?? '—' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="border-t border-slate-100 bg-slate-50/50 dark:border-slate-800 dark:bg-slate-800/30">
                            <td colspan="4" class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total</td>
                            <td class="px-5 py-3 text-right font-mono font-semibold tabular-nums text-rose-600 dark:text-rose-400">{{ number_format($totalDebit, 2) }}</td>
                            <td class="px-5 py-3 text-right font-mono font-semibold tabular-nums text-emerald-600 dark:text-emerald-400">{{ number_format($totalCredit, 2) }}</td>
                            <td></td>
                        </tr>
                        <tr class="border-t border-slate-100 bg-slate-50/50 dark:border-slate-800 dark:bg-slate-800/30">
                            <td colspan="5" class="px-5 py-3 text-right text-sm font-semibold text-slate-700 dark:text-slate-300">Balance</td>
                            <td class="px-5 py-3 text-right font-mono font-bold tabular-nums {{ $balance > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                                PKR {{ number_format(abs($balance), 2) }}
                            </td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <div class="border-t border-slate-100 px-5 py-3 dark:border-slate-800">
                {{ $entries->links() }}
            </div>
        @endif
    </x-card>
</div>
@endsection
