@extends('layouts.app', ['title' => 'Purchase ' . $purchase->reference])

@section('content')
<div class="space-y-5">

    @if(session('success'))
    <x-alert type="success">{{ session('success') }}</x-alert>
    @endif

    <x-page-header :title="'Purchase: ' . $purchase->reference"
                   :description="$purchase->supplier_name">
        <x-slot:actions>
            <x-button variant="secondary" href="{{ route('purchases.index') }}">← Purchases</x-button>
            @if($purchase->status === 'draft')
            <form method="POST" action="{{ route('purchases.finalize', $purchase->id) }}" class="inline">
                @csrf
                <x-button variant="success" type="submit">Finalize & Receive Stock</x-button>
            </form>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_18rem]">

        {{-- Items --}}
        <x-card padding="none">
            <div class="border-b border-slate-100 px-5 py-3.5 dark:border-slate-800">
                <h3 class="text-xs font-semibold uppercase tracking-widest text-slate-400 dark:text-slate-500">Items</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-100 text-left dark:border-slate-800">
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Product</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Qty</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Base Qty</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Unit Cost</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Line Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($purchase->items as $item)
                        <tr class="transition-colors hover:bg-slate-50/70 dark:hover:bg-slate-800/50">
                            <td class="px-5 py-3">
                                <p class="font-medium text-slate-900 dark:text-slate-100">{{ $item->product->name }}</p>
                                <p class="font-mono text-xs text-slate-400 dark:text-slate-500">{{ $item->product->sku }}</p>
                            </td>
                            <td class="px-5 py-3 text-right font-mono tabular-nums text-slate-600 dark:text-slate-400">
                                {{ $item->quantity }} {{ $item->unit }}
                            </td>
                            <td class="px-5 py-3 text-right font-mono tabular-nums text-slate-600 dark:text-slate-400">
                                {{ $item->base_quantity }} {{ $item->product->base_unit }}
                            </td>
                            <td class="px-5 py-3 text-right font-mono tabular-nums text-slate-600 dark:text-slate-400">
                                PKR {{ number_format($item->unit_cost, 2) }}
                            </td>
                            <td class="px-5 py-3 text-right font-mono font-semibold tabular-nums text-slate-900 dark:text-slate-100">
                                PKR {{ number_format($item->line_total, 2) }}
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="border-t border-slate-100 bg-slate-50/50 dark:border-slate-800 dark:bg-slate-800/30">
                            <td colspan="4" class="px-5 py-3 text-right text-sm font-semibold text-slate-700 dark:text-slate-300">Total</td>
                            <td class="px-5 py-3 text-right font-mono text-base font-bold tabular-nums text-slate-900 dark:text-slate-100">
                                PKR {{ number_format($purchase->total, 2) }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </x-card>

        {{-- Details sidebar --}}
        <div class="space-y-4">
            <x-card>
                <div class="border-b border-slate-100 pb-3 dark:border-slate-800">
                    <h3 class="text-xs font-semibold uppercase tracking-widest text-slate-400 dark:text-slate-500">Details</h3>
                </div>
                <dl class="mt-3 space-y-3 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-slate-500 dark:text-slate-400">Status</dt>
                        <dd>
                            @php
                                $statusStyles = ['draft' => 'bg-slate-50 text-slate-700 ring-slate-500/20', 'received' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20', 'cancelled' => 'bg-rose-50 text-rose-700 ring-rose-600/20'];
                                $sStyle = $statusStyles[$purchase->status] ?? $statusStyles['draft'];
                            @endphp
                            <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $sStyle }}">
                                {{ ucfirst($purchase->status) }}
                            </span>
                        </dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-slate-500 dark:text-slate-400">Payment</dt>
                        <dd>
                            @php
                                $payStyles = ['pending' => 'bg-amber-50 text-amber-700 ring-amber-600/20', 'paid' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20', 'partial' => 'bg-sky-50 text-sky-700 ring-sky-500/20'];
                                $pStyle = $payStyles[$purchase->payment_status] ?? $payStyles['pending'];
                            @endphp
                            <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $pStyle }}">
                                {{ ucfirst($purchase->payment_status) }}
                            </span>
                        </dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-slate-500 dark:text-slate-400">Invoice date</dt>
                        <dd class="font-medium text-slate-900 dark:text-slate-100">{{ $purchase->invoice_date?->format('d M Y') ?? '—' }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-slate-500 dark:text-slate-400">Received at</dt>
                        <dd class="font-medium text-slate-900 dark:text-slate-100">{{ $purchase->received_at?->format('d M Y H:i') ?? '—' }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-slate-500 dark:text-slate-400">Amount paid</dt>
                        <dd class="font-mono font-medium tabular-nums text-slate-900 dark:text-slate-100">PKR {{ number_format($purchase->amount_paid, 2) }}</dd>
                    </div>
                    <div class="flex justify-between border-t border-slate-100 pt-3 dark:border-slate-800">
                        <dt class="text-slate-500 dark:text-slate-400">Balance due</dt>
                        <dd class="font-mono font-semibold tabular-nums {{ ($purchase->total - $purchase->amount_paid) > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                            PKR {{ number_format($purchase->total - $purchase->amount_paid, 2) }}
                        </dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-slate-500 dark:text-slate-400">Created by</dt>
                        <dd class="font-medium text-slate-900 dark:text-slate-100">{{ $purchase->creator?->name ?? '—' }}</dd>
                    </div>
                </dl>
            </x-card>
        </div>

    </div>
</div>
@endsection
