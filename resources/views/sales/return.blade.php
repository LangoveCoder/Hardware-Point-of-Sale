@extends('layouts.app', ['title' => 'Return — ' . $sale->reference])

@section('content')
<div class="space-y-6">
    <x-page-header title="Process Return" :description="'Sale ' . $sale->reference">
        <x-slot:actions>
            <x-button variant="secondary" href="{{ route('sales.index') }}">← Sales</x-button>
        </x-slot:actions>
    </x-page-header>

    {{-- Sale summary --}}
    <x-card>
        <div class="grid gap-4 sm:grid-cols-4 text-sm">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Reference</p>
                <p class="mt-1 font-mono font-semibold text-slate-900 dark:text-slate-100">{{ $sale->reference }}</p>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Date</p>
                <p class="mt-1 text-slate-700 dark:text-slate-300">
                    {{ ($sale->sold_at ?? $sale->created_at)->setTimezone('Asia/Karachi')->format('d M Y, h:i A') }}
                </p>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Cashier</p>
                <p class="mt-1 text-slate-700 dark:text-slate-300">{{ $sale->cashier?->name ?? '—' }}</p>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Sale Total</p>
                <p class="mt-1 font-mono font-bold text-slate-900 dark:text-slate-100">PKR {{ number_format($sale->total, 2) }}</p>
            </div>
        </div>
        @if($sale->customer)
        <div class="mt-3 border-t border-slate-100 pt-3 dark:border-slate-800">
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Customer: <span class="font-medium text-slate-700 dark:text-slate-300">{{ $sale->customer->name }}</span>
                @if($sale->payment_method === 'credit')
                    <span class="ml-2 inline-flex items-center rounded-full bg-rose-50 px-2 py-0.5 text-xs font-semibold text-rose-700 ring-1 ring-inset ring-rose-600/20 dark:bg-rose-900/30 dark:text-rose-300">Credit sale</span>
                @endif
            </p>
        </div>
        @endif
    </x-card>

    @if($errors->any())
        <x-alert type="error">{{ $errors->first() }}</x-alert>
    @endif

    <form method="POST" action="{{ route('sales.return', $sale->id) }}">
        @csrf

        {{-- Items table --}}
        <x-card padding="none">
            <div class="border-b border-slate-100 px-5 py-3.5 dark:border-slate-800">
                <h3 class="text-xs font-semibold uppercase tracking-widest text-slate-400 dark:text-slate-500">Select Items to Return</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-100 text-left dark:border-slate-800">
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Item</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Orig. Qty</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Returned</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Available</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Unit Price</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500 w-32">Qty to Return</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($sale->items->where('line_type', '!=', 'component') as $item)
                        @php
                            $returned  = (float) ($alreadyReturned[$item->id] ?? 0);
                            $available = (float) $item->quantity - $returned;
                        @endphp
                        <tr class="{{ $available <= 0 ? 'opacity-40' : '' }} transition-colors hover:bg-slate-50/70 dark:hover:bg-slate-800/50">
                            <td class="px-5 py-3">
                                <p class="font-medium text-slate-900 dark:text-slate-100">{{ $item->description }}</p>
                                <p class="text-xs text-slate-400 dark:text-slate-500">
                                    {{ $item->line_type === 'bundle' ? 'Bundle' : ($item->unit ?? '') }}
                                    @if($item->line_type === 'bundle')
                                        <span class="ml-1 inline-flex items-center rounded-full bg-purple-50 px-1.5 py-0.5 text-xs font-semibold text-purple-700 ring-1 ring-inset ring-purple-500/20 dark:bg-purple-900/30 dark:text-purple-300">Bundle</span>
                                    @endif
                                </p>
                            </td>
                            <td class="px-5 py-3 text-right font-mono tabular-nums text-slate-700 dark:text-slate-300">
                                {{ number_format($item->quantity, 2) }}
                            </td>
                            <td class="px-5 py-3 text-right font-mono tabular-nums {{ $returned > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-slate-400 dark:text-slate-600' }}">
                                {{ $returned > 0 ? number_format($returned, 2) : '—' }}
                            </td>
                            <td class="px-5 py-3 text-right font-mono tabular-nums {{ $available > 0 ? 'text-slate-700 dark:text-slate-300' : 'text-slate-400 dark:text-slate-600' }}">
                                {{ number_format($available, 2) }}
                            </td>
                            <td class="px-5 py-3 text-right font-mono tabular-nums text-slate-700 dark:text-slate-300">
                                PKR {{ number_format($item->unit_price, 2) }}
                            </td>
                            <td class="px-5 py-3 text-right">
                                @if($available > 0)
                                    <input type="number"
                                           name="items[{{ $item->id }}]"
                                           value="{{ old('items.' . $item->id, 0) }}"
                                           min="0"
                                           max="{{ $available }}"
                                           step="{{ $item->line_type === 'bundle' ? '1' : 'any' }}"
                                           class="h-9 w-28 rounded-lg border border-slate-200 bg-white px-3 text-right font-mono text-sm tabular-nums text-slate-900 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                @else
                                    <span class="text-xs text-slate-400 dark:text-slate-500">Fully returned</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>

        {{-- Return options --}}
        <x-card class="mt-4">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">Refund Method</label>
                    <select name="refund_method" required
                            class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="cash" @selected(old('refund_method', 'cash') === 'cash')>Cash Refund</option>
                        @if($sale->customer_id)
                        <option value="account_credit" @selected(old('refund_method') === 'account_credit')>Account Credit (reduce balance)</option>
                        @endif
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">Reason <span class="font-normal text-slate-400">(optional)</span></label>
                    <input type="text" name="reason" value="{{ old('reason') }}"
                           placeholder="e.g. Defective, wrong item, customer changed mind…"
                           class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>
            </div>

            <div class="mt-4 flex items-center justify-end gap-3">
                <a href="{{ route('sales.index') }}"
                   class="inline-flex h-9 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                    Cancel
                </a>
                <button type="submit"
                        class="inline-flex h-9 items-center rounded-lg bg-amber-500 px-5 text-sm font-semibold text-white shadow-sm hover:bg-amber-600">
                    Process Return
                </button>
            </div>
        </x-card>
    </form>
</div>
@endsection
