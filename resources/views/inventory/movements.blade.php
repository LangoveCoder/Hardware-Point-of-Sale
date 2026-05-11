@extends('layouts.app', ['title' => 'Stock History — ' . $product->name])

@section('content')
<div class="space-y-5">

    <x-page-header :title="'Stock History: ' . $product->name"
                   :description="$product->sku . ' · ' . $product->base_unit">
        <x-slot:actions>
            <x-button variant="secondary" href="{{ route('inventory.index') }}">← Inventory</x-button>
        </x-slot:actions>
    </x-page-header>

    {{-- Current stock summary --}}
    <div class="grid gap-3 sm:grid-cols-3">
        <x-card>
            <p class="text-xs font-semibold uppercase tracking-widest text-slate-400 dark:text-slate-500">Current Stock</p>
            <p class="mt-2 font-mono text-2xl font-semibold tabular-nums text-slate-900 dark:text-white">
                {{ $currentStock }}
                <span class="text-base font-normal text-slate-500 dark:text-slate-400">{{ $product->base_unit }}</span>
            </p>
        </x-card>
        <x-card>
            <p class="text-xs font-semibold uppercase tracking-widest text-slate-400 dark:text-slate-500">Reorder Level</p>
            <p class="mt-2 font-mono text-2xl font-semibold tabular-nums text-slate-900 dark:text-white">
                {{ $product->reorder_level }}
                <span class="text-base font-normal text-slate-500 dark:text-slate-400">{{ $product->base_unit }}</span>
            </p>
        </x-card>
        <x-card>
            <p class="text-xs font-semibold uppercase tracking-widest text-slate-400 dark:text-slate-500">Product Type</p>
            <p class="mt-2 text-lg font-semibold text-slate-900 dark:text-white">{{ ucfirst($product->product_type) }}</p>
            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ $product->category?->name ?? '—' }}</p>
        </x-card>
    </div>

    {{-- Movement timeline --}}
    <x-card padding="none">
        <div class="border-b border-slate-100 px-5 py-3.5 dark:border-slate-800">
            <h3 class="text-xs font-semibold uppercase tracking-widest text-slate-400 dark:text-slate-500">Movement History</h3>
        </div>
        @if($movements->isEmpty())
            <div class="p-6">
                <x-empty-state icon="archiveBox" title="No movements recorded"
                               description="Stock movements will appear here after purchases, sales, or adjustments." />
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-100 text-left dark:border-slate-800">
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Date</th>
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Type</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Delta</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Before</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">After</th>
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Reason</th>
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Actor</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($movements as $movement)
                        @php
                            $delta = (float) $movement->quantity_delta;
                            $typeStyles = [
                                'purchase'   => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20 dark:bg-emerald-900/30 dark:text-emerald-300 dark:ring-emerald-500/30',
                                'sale'       => 'bg-sky-50 text-sky-700 ring-sky-500/20 dark:bg-sky-900/30 dark:text-sky-300 dark:ring-sky-500/30',
                                'adjustment' => 'bg-slate-50 text-slate-700 ring-slate-500/20 dark:bg-slate-800 dark:text-slate-300 dark:ring-slate-500/30',
                                'damage'     => 'bg-rose-50 text-rose-700 ring-rose-600/20 dark:bg-rose-900/30 dark:text-rose-300 dark:ring-rose-500/30',
                                'return'     => 'bg-purple-50 text-purple-700 ring-purple-500/20 dark:bg-purple-900/30 dark:text-purple-300 dark:ring-purple-500/30',
                            ];
                            $typeStyle = $typeStyles[$movement->movement_type] ?? $typeStyles['adjustment'];
                        @endphp
                        <tr class="transition-colors hover:bg-slate-50/70 dark:hover:bg-slate-800/50">
                            <td class="whitespace-nowrap px-5 py-3 text-slate-600 dark:text-slate-400">
                                {{ $movement->created_at->format('d M Y H:i') }}
                            </td>
                            <td class="px-5 py-3">
                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $typeStyle }}">
                                    {{ ucfirst($movement->movement_type) }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-right font-mono font-semibold tabular-nums {{ $delta >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                {{ $delta >= 0 ? '+' : '' }}{{ $movement->quantity_delta }}
                            </td>
                            <td class="px-5 py-3 text-right font-mono tabular-nums text-slate-600 dark:text-slate-400">{{ $movement->quantity_before }}</td>
                            <td class="px-5 py-3 text-right font-mono font-medium tabular-nums text-slate-900 dark:text-slate-100">{{ $movement->quantity_after }}</td>
                            <td class="max-w-xs truncate px-5 py-3 text-slate-600 dark:text-slate-400">{{ $movement->reason ?? '—' }}</td>
                            <td class="px-5 py-3 text-slate-500 dark:text-slate-400">{{ $movement->actor?->name ?? 'System' }}</td>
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
