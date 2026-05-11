@extends('layouts.app', ['title' => 'Purchases'])

@section('content')
<div class="space-y-5">

    <x-page-header title="Purchases" description="Supplier purchase history and stock-in records.">
        <x-slot:actions>
            <x-button variant="primary" icon="plus" href="{{ route('purchases.create') }}">
                New Purchase
            </x-button>
        </x-slot:actions>
    </x-page-header>

    {{-- Filters --}}
    <form method="GET" action="{{ route('purchases.index') }}" class="flex flex-wrap gap-2">
        <input type="text" name="supplier" value="{{ request('supplier') }}"
               placeholder="Supplier name…"
               class="h-9 rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-700 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:placeholder-slate-500">
        <select name="status"
                class="h-9 rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-700 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
            <option value="">All statuses</option>
            <option value="draft"     @selected(request('status') === 'draft')>Draft</option>
            <option value="received"  @selected(request('status') === 'received')>Received</option>
            <option value="cancelled" @selected(request('status') === 'cancelled')>Cancelled</option>
        </select>
        <select name="payment_status"
                class="h-9 rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-700 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
            <option value="">All payment</option>
            <option value="pending" @selected(request('payment_status') === 'pending')>Pending</option>
            <option value="paid"    @selected(request('payment_status') === 'paid')>Paid</option>
            <option value="partial" @selected(request('payment_status') === 'partial')>Partial</option>
        </select>
        <button type="submit"
                class="inline-flex h-9 items-center gap-2 rounded-lg bg-indigo-600 px-4 text-sm font-medium text-white shadow-sm hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-600">
            Filter
        </button>
    </form>

    <x-card padding="none">
        @if($purchases->isEmpty())
            <div class="p-6">
                <x-empty-state icon="truck" title="No purchases found"
                               description="Record a new purchase to start tracking stock-in." />
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-100 text-left dark:border-slate-800">
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Reference</th>
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Supplier</th>
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Date</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Total</th>
                            <th class="px-5 py-3 text-center text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Status</th>
                            <th class="px-5 py-3 text-center text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Payment</th>
                            <th class="px-5 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($purchases as $purchase)
                        <tr class="transition-colors hover:bg-slate-50/70 dark:hover:bg-slate-800/50">
                            <td class="px-5 py-3 font-mono text-xs font-medium text-slate-700 dark:text-slate-300">{{ $purchase->reference }}</td>
                            <td class="px-5 py-3 font-medium text-slate-900 dark:text-slate-100">{{ $purchase->supplier_name }}</td>
                            <td class="px-5 py-3 text-slate-600 dark:text-slate-400">
                                {{ $purchase->invoice_date?->format('d M Y') ?? '—' }}
                            </td>
                            <td class="px-5 py-3 text-right font-mono font-semibold tabular-nums text-slate-900 dark:text-slate-100">
                                PKR {{ number_format($purchase->total, 2) }}
                            </td>
                            <td class="px-5 py-3 text-center">
                                @php
                                    $statusStyles = [
                                        'draft'     => 'bg-slate-50 text-slate-700 ring-slate-500/20 dark:bg-slate-800 dark:text-slate-300 dark:ring-slate-500/30',
                                        'received'  => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20 dark:bg-emerald-900/30 dark:text-emerald-300 dark:ring-emerald-500/30',
                                        'cancelled' => 'bg-rose-50 text-rose-700 ring-rose-600/20 dark:bg-rose-900/30 dark:text-rose-300 dark:ring-rose-500/30',
                                    ];
                                    $sStyle = $statusStyles[$purchase->status] ?? $statusStyles['draft'];
                                @endphp
                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $sStyle }}">
                                    {{ ucfirst($purchase->status) }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-center">
                                @php
                                    $payStyles = [
                                        'pending' => 'bg-amber-50 text-amber-700 ring-amber-600/20 dark:bg-amber-900/30 dark:text-amber-300 dark:ring-amber-500/30',
                                        'paid'    => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20 dark:bg-emerald-900/30 dark:text-emerald-300 dark:ring-emerald-500/30',
                                        'partial' => 'bg-sky-50 text-sky-700 ring-sky-500/20 dark:bg-sky-900/30 dark:text-sky-300 dark:ring-sky-500/30',
                                    ];
                                    $pStyle = $payStyles[$purchase->payment_status] ?? $payStyles['pending'];
                                @endphp
                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $pStyle }}">
                                    {{ ucfirst($purchase->payment_status) }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-right">
                                <a href="{{ route('purchases.show', $purchase) }}"
                                   class="text-xs font-medium text-indigo-600 hover:underline dark:text-indigo-400">View</a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-5 py-3 dark:border-slate-800">
                {{ $purchases->withQueryString()->links() }}
            </div>
        @endif
    </x-card>

</div>
@endsection
