@extends('layouts.app', ['title' => 'Inventory'])

@section('content')
<div class="space-y-5" x-data="inventoryAdjust()">

    <x-page-header title="Inventory" description="Current stock levels across all products.">
        <x-slot:actions>
            <x-button variant="secondary" href="{{ route('inventory.index', ['low_stock' => 1]) }}">
                Low Stock
                @if($lowStockCount > 0)
                    <span class="ml-1 inline-flex items-center rounded-full bg-amber-50 px-2 py-0.5 text-xs font-bold text-amber-700 ring-1 ring-inset ring-amber-600/20 dark:bg-amber-900/30 dark:text-amber-300 dark:ring-amber-500/30">
                        {{ $lowStockCount }}
                    </span>
                @endif
            </x-button>
            <x-button variant="secondary" href="{{ route('inventory.index', ['out_of_stock' => 1]) }}">
                Out of Stock
                @if($outOfStockCount > 0)
                    <span class="ml-1 inline-flex items-center rounded-full bg-rose-50 px-2 py-0.5 text-xs font-bold text-rose-700 ring-1 ring-inset ring-rose-600/20 dark:bg-rose-900/30 dark:text-rose-300 dark:ring-rose-500/30">
                        {{ $outOfStockCount }}
                    </span>
                @endif
            </x-button>
        </x-slot:actions>
    </x-page-header>

    {{-- Filters --}}
    <form method="GET" action="{{ route('inventory.index') }}" class="flex flex-wrap gap-2">
        <input type="text" name="q" value="{{ request('q') }}"
               placeholder="Search product…"
               class="h-9 rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-700 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:placeholder-slate-500">
        <label class="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-300">
            <input type="checkbox" name="low_stock" value="1" @checked(request()->boolean('low_stock'))
                   class="rounded border-slate-300 text-amber-500 dark:border-slate-600">
            Low stock only
        </label>
        <label class="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-300">
            <input type="checkbox" name="out_of_stock" value="1" @checked(request()->boolean('out_of_stock'))
                   class="rounded border-slate-300 text-rose-500 dark:border-slate-600">
            Out of stock only
        </label>
        <button type="submit"
                class="inline-flex h-9 items-center gap-2 rounded-lg bg-indigo-600 px-4 text-sm font-medium text-white shadow-sm hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-600">
            Filter
        </button>
        @if(request()->hasAny(['low_stock', 'out_of_stock', 'q']))
            <a href="{{ route('inventory.index') }}"
               class="inline-flex h-9 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm text-slate-600 transition-colors hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                Clear
            </a>
        @endif
    </form>

    {{-- Table --}}
    <x-card padding="none">
        @if($items->isEmpty())
            <div class="p-6">
                <x-empty-state icon="archiveBox" title="No inventory items found"
                               description="Try adjusting your filters." />
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-100 text-left dark:border-slate-800">
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Product</th>
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Category</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">On Hand</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Reorder At</th>
                            <th class="px-5 py-3 text-center text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Status</th>
                            <th class="px-5 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($items as $item)
                        @php
                            $qty = (float) $item->quantity_on_hand;
                            $reorder = (float) $item->reorder_level;
                            $isOut = $qty <= 0;
                            $isLow = !$isOut && $qty <= $reorder;
                        @endphp
                        <tr class="transition-colors hover:bg-slate-50/70 dark:hover:bg-slate-800/50">
                            <td class="px-5 py-3">
                                <p class="font-medium text-slate-900 dark:text-slate-100">{{ $item->product->name }}</p>
                                <p class="font-mono text-xs text-slate-400 dark:text-slate-500">{{ $item->product->sku }}</p>
                            </td>
                            <td class="px-5 py-3 text-slate-600 dark:text-slate-400">
                                {{ $item->product->category?->name ?? '—' }}
                            </td>
                            <td class="px-5 py-3 text-right font-mono font-semibold tabular-nums
                                {{ $isOut ? 'text-rose-600 dark:text-rose-400' : ($isLow ? 'text-amber-600 dark:text-amber-400' : 'text-slate-900 dark:text-slate-100') }}">
                                {{ $item->quantity_on_hand }}
                                <span class="text-xs font-normal text-slate-400 dark:text-slate-500">{{ $item->product->base_unit }}</span>
                            </td>
                            <td class="px-5 py-3 text-right font-mono tabular-nums text-slate-600 dark:text-slate-400">
                                {{ $item->reorder_level }}
                                <span class="text-xs text-slate-400 dark:text-slate-500">{{ $item->product->base_unit }}</span>
                            </td>
                            <td class="px-5 py-3 text-center">
                                @if($isOut)
                                    <span class="inline-flex items-center rounded-full bg-rose-50 px-2 py-0.5 text-xs font-semibold text-rose-700 ring-1 ring-inset ring-rose-600/20 dark:bg-rose-900/30 dark:text-rose-300 dark:ring-rose-500/30">Out of stock</span>
                                @elseif($isLow)
                                    <span class="inline-flex items-center rounded-full bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-700 ring-1 ring-inset ring-amber-600/20 dark:bg-amber-900/30 dark:text-amber-300 dark:ring-amber-500/30">Low stock</span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/20 dark:bg-emerald-900/30 dark:text-emerald-300 dark:ring-emerald-500/30">OK</span>
                                @endif
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex items-center justify-end gap-3">
                                    <a href="{{ route('inventory.movements', $item->product) }}"
                                       class="text-xs font-medium text-indigo-600 hover:underline dark:text-indigo-400">History</a>
                                    <button type="button"
                                            @click="openAdjust({{ $item->product->id }}, '{{ addslashes($item->product->name) }}', {{ $qty }}, '{{ $item->product->base_unit }}')"
                                            class="text-xs font-medium text-slate-500 hover:underline hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200">
                                        Adjust
                                    </button>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-5 py-3 dark:border-slate-800">
                {{ $items->withQueryString()->links() }}
            </div>
        @endif
    </x-card>

    {{-- Adjust stock modal --}}
    <div x-show="open" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-sm"
         @keydown.escape.window="open = false">
        <div class="w-full max-w-sm rounded-2xl bg-white p-6 shadow-2xl dark:bg-slate-900" @click.stop>
            <h3 class="mb-1 text-base font-semibold text-slate-900 dark:text-white">Adjust Stock</h3>
            <p class="mb-4 text-sm text-slate-500 dark:text-slate-400" x-text="productName"></p>

            <div class="space-y-4">
                <div class="rounded-lg bg-slate-50 px-4 py-3 text-sm dark:bg-slate-800 dark:text-slate-300">
                    Current stock:
                    <span class="font-semibold" x-text="currentStock + ' ' + unit"></span>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">Movement type</label>
                    <select x-model="movementType"
                            class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        <option value="adjustment">Manual adjustment</option>
                        <option value="damage">Damage / write-off</option>
                        <option value="return">Customer return</option>
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">
                        Delta quantity
                        <span class="font-normal text-slate-400 dark:text-slate-500">(positive = add, negative = remove)</span>
                    </label>
                    <input type="number" x-model="delta" step="any"
                           class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        New stock will be:
                        <span class="font-semibold"
                              :class="(parseFloat(currentStock) + parseFloat(delta || 0)) < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400'"
                              x-text="(parseFloat(currentStock) + parseFloat(delta || 0)).toFixed(3) + ' ' + unit">
                        </span>
                    </p>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">
                        Reason <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" x-model="reason" placeholder="e.g. Damaged in transit, stock count correction…"
                           class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:placeholder:text-slate-500">
                </div>

                <p x-show="error" x-text="error" class="text-xs text-rose-600 dark:text-rose-400"></p>

                <div class="flex gap-2 pt-1">
                    <button type="button" @click="submitAdjust()"
                            :disabled="loading || !reason.trim() || delta == 0 || delta === ''"
                            class="flex-1 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50 dark:bg-indigo-500 dark:hover:bg-indigo-600">
                        <span x-show="!loading">Apply</span>
                        <span x-show="loading">Saving…</span>
                    </button>
                    <button type="button" @click="open = false"
                            class="flex-1 rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                        Cancel
                    </button>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
function inventoryAdjust() {
    return {
        open: false,
        productId: null,
        productName: '',
        currentStock: 0,
        unit: '',
        movementType: 'adjustment',
        delta: '',
        reason: '',
        loading: false,
        error: null,

        openAdjust(id, name, stock, unit) {
            this.productId   = id;
            this.productName = name;
            this.currentStock = stock;
            this.unit        = unit;
            this.movementType = 'adjustment';
            this.delta       = '';
            this.reason      = '';
            this.error       = null;
            this.open        = true;
        },

        async submitAdjust() {
            if (!this.reason.trim() || this.delta == 0 || this.delta === '') return;
            this.loading = true;
            this.error   = null;

            try {
                const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
                const res  = await fetch('/inventory/adjust', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({
                        product_id:    this.productId,
                        delta_quantity: parseFloat(this.delta),
                        movement_type: this.movementType,
                        reason:        this.reason,
                    }),
                });

                if (!res.ok) {
                    const err = await res.json();
                    this.error = err.message ?? 'Adjustment failed.';
                    return;
                }

                window.location.reload();
            } catch {
                this.error = 'Network error. Please try again.';
            } finally {
                this.loading = false;
            }
        },
    };
}
</script>
@endpush
