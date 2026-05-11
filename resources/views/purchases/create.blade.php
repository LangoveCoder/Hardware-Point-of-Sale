@extends('layouts.app', ['title' => 'New Purchase'])

@section('content')
<div class="space-y-6" x-data="purchaseForm()">

    <x-page-header title="New Purchase" description="Record stock received from a supplier.">
        <x-slot:actions>
            <x-button variant="secondary" href="{{ route('purchases.index') }}">← Purchases</x-button>
        </x-slot:actions>
    </x-page-header>

    <form @submit.prevent="submitPurchase()">
        @csrf

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">

            {{-- Left: supplier + items --}}
            <div class="space-y-5">

                {{-- Supplier details --}}
                <x-card title="Supplier">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">
                                Supplier name <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" x-model="supplierName" required
                                   placeholder="e.g. Ahmed Tiles Co."
                                   class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">Phone</label>
                            <input type="text" x-model="supplierPhone"
                                   placeholder="03xx-xxxxxxx"
                                   class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">Invoice date</label>
                            <input type="date" x-model="invoiceDate"
                                   class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">Supplier reference</label>
                            <input type="text" x-model="reference"
                                   placeholder="Auto-generated if blank"
                                   class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </div>
                    </div>
                </x-card>

                {{-- Product search + add line --}}
                <x-card title="Add Products">
                    <div class="flex gap-2">
                        <label class="relative flex-1">
                            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400 [&>svg]:h-5 [&>svg]:w-5"
                                  x-html="$icon('magnifyingGlass')"></span>
                            <input type="text" x-model="searchQuery"
                                   @input.debounce.300ms="searchProducts()"
                                   placeholder="Search product by name or SKU…"
                                   autocomplete="off"
                                   class="h-9 w-full rounded-lg border border-slate-200 bg-white pl-10 pr-3 text-sm text-slate-900 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:placeholder:text-slate-500">
                        </label>
                    </div>

                    {{-- Search results --}}
                    <div x-show="searchResults.length > 0"
                         class="mt-2 divide-y divide-slate-100 overflow-hidden rounded-lg border border-slate-200 bg-white shadow-md dark:divide-slate-700 dark:border-slate-700 dark:bg-slate-800">
                        <template x-for="product in searchResults" :key="product.id">
                            <button type="button" @click="addLine(product)"
                                    class="flex w-full items-center gap-3 px-4 py-3 text-left hover:bg-indigo-50 dark:hover:bg-indigo-900/20">
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium text-slate-900 dark:text-slate-100" x-text="product.name"></p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400"
                                       x-text="product.sku + ' · Base: ' + product.base_unit"></p>
                                </div>
                                <span class="text-xs text-slate-400 dark:text-slate-500" x-text="'PKR ' + product.base_price"></span>
                            </button>
                        </template>
                    </div>
                </x-card>

                {{-- Line items --}}
                <x-card title="Items" padding="none">
                    <div x-show="lines.length === 0" class="p-5">
                        <x-empty-state icon="cube" title="No items added"
                                       description="Search for a product above to add it." />
                    </div>

                    <template x-for="(line, index) in lines" :key="index">
                        <div class="grid grid-cols-[minmax(0,1fr)_7rem_7rem_7rem_3rem] items-end gap-3 border-b border-slate-100 px-5 py-4 last:border-0 dark:border-slate-800">
                            <div>
                                <p class="text-sm font-medium text-slate-900 dark:text-slate-100" x-text="line.name"></p>
                                <p class="text-xs text-slate-500 dark:text-slate-400" x-text="line.sku"></p>
                                <div class="mt-1.5 flex gap-2">
                                    <select x-model="line.unit" @change="recalcLine(index)"
                                            class="h-8 rounded-md border border-slate-200 bg-white px-2 text-xs text-slate-900 transition-colors focus:border-indigo-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                        <template x-for="unit in line.available_units" :key="unit">
                                            <option :value="unit" x-text="unit"></option>
                                        </template>
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label class="mb-1 block text-xs text-slate-500 dark:text-slate-400">Qty</label>
                                <input type="number" x-model="line.quantity" min="0.001" step="any"
                                       @input="recalcLine(index)"
                                       class="h-9 w-full rounded-lg border border-slate-200 bg-white px-2 text-sm text-slate-900 transition-colors focus:border-indigo-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                            </div>
                            <div>
                                <label class="mb-1 block text-xs text-slate-500 dark:text-slate-400">Unit cost</label>
                                <input type="number" x-model="line.unit_cost" min="0" step="0.01"
                                       @input="recalcLine(index)"
                                       class="h-9 w-full rounded-lg border border-slate-200 bg-white px-2 text-sm text-slate-900 transition-colors focus:border-indigo-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                            </div>
                            <div>
                                <label class="mb-1 block text-xs text-slate-500 dark:text-slate-400">Line total</label>
                                <div class="flex h-9 items-center rounded-lg border border-slate-200 bg-slate-50 px-2 text-sm font-medium text-slate-700 dark:border-slate-700 dark:bg-slate-800/50 dark:text-slate-300"
                                     x-text="'PKR ' + line.line_total.toFixed(2)"></div>
                            </div>
                            <div class="flex items-end pb-0.5">
                                <button type="button" @click="lines.splice(index, 1)"
                                        class="rounded p-1 text-slate-400 hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-900/20 dark:hover:text-rose-400">
                                    <span class="h-4 w-4 [&>svg]:h-4 [&>svg]:w-4" x-html="$icon('xMark')"></span>
                                </button>
                            </div>
                        </div>
                    </template>
                </x-card>

            </div>

            {{-- Right: summary + submit --}}
            <div class="space-y-4">
                <x-card title="Summary">
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span class="text-slate-500 dark:text-slate-400">Items</span>
                            <span class="text-slate-900 dark:text-slate-100" x-text="lines.length"></span>
                        </div>
                        <div class="flex justify-between border-t border-slate-100 pt-2 text-base font-bold dark:border-slate-800">
                            <span class="text-slate-900 dark:text-slate-100">Total</span>
                            <span class="text-slate-900 dark:text-slate-100" x-text="'PKR ' + grandTotal.toFixed(2)"></span>
                        </div>
                    </div>

                    <div class="mt-4 space-y-3">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">Amount paid</label>
                            <input type="number" x-model="amountPaid" min="0" step="0.01"
                                   class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">Payment status</label>
                            <select x-model="paymentStatus"
                                    class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                <option value="pending">Pending</option>
                                <option value="paid">Paid</option>
                                <option value="partial">Partial</option>
                            </select>
                        </div>
                    </div>

                    <p x-show="error" x-text="error" class="mt-3 text-sm text-rose-600 dark:text-rose-400"></p>

                    <div class="mt-4">
                        <button type="submit"
                                :disabled="lines.length === 0 || !supplierName.trim() || loading"
                                class="flex w-full items-center justify-center gap-2 rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50 dark:bg-emerald-500 dark:hover:bg-emerald-600">
                            <span x-show="!loading">Receive Purchase</span>
                            <span x-show="loading">Saving…</span>
                        </button>
                    </div>
                </x-card>
            </div>

        </div>
    </form>

</div>
@endsection

@push('scripts')
<script>
function purchaseForm() {
    return {
        supplierName:  '',
        supplierPhone: '',
        invoiceDate:   new Date().toISOString().split('T')[0],
        reference:     '',
        amountPaid:    0,
        paymentStatus: 'pending',
        searchQuery:   '',
        searchResults: [],
        lines:         [],
        loading:       false,
        error:         null,

        get grandTotal() {
            return this.lines.reduce((s, l) => s + l.line_total, 0);
        },

        async searchProducts() {
            const q = this.searchQuery.trim();
            if (q.length < 1) { this.searchResults = []; return; }
            try {
                const res = await fetch(`/products/search?q=${encodeURIComponent(q)}&limit=10`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                this.searchResults = res.ok ? await res.json() : [];
            } catch { this.searchResults = []; }
        },

        addLine(product) {
            this.lines.push({
                product_id:      product.id,
                name:            product.name,
                sku:             product.sku,
                base_unit:       product.base_unit,
                available_units: product.available_units,
                unit:            product.base_unit,
                quantity:        1,
                base_quantity:   1,
                unit_cost:       product.cost_price || 0,
                line_total:      product.cost_price || 0,
            });
            this.searchQuery   = '';
            this.searchResults = [];
        },

        recalcLine(index) {
            const line = this.lines[index];
            const qty  = parseFloat(line.quantity) || 0;
            const cost = parseFloat(line.unit_cost) || 0;
            line.line_total    = parseFloat((qty * cost).toFixed(2));
            // For simplicity, base_quantity = quantity (conversion handled server-side in future).
            line.base_quantity = qty;
        },

        async submitPurchase() {
            if (this.lines.length === 0 || !this.supplierName.trim()) return;
            this.loading = true;
            this.error   = null;

            try {
                const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

                // Auto-generate reference if blank.
                let ref = this.reference.trim();
                if (!ref) {
                    const refRes = await fetch('/purchases/reference', {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    });
                    if (refRes.ok) {
                        const data = await refRes.json();
                        ref = data.reference;
                    } else {
                        ref = 'PO-' + Date.now();
                    }
                }

                const payload = {
                    reference:      ref,
                    supplier_name:  this.supplierName,
                    supplier_phone: this.supplierPhone || null,
                    invoice_date:   this.invoiceDate,
                    total:          this.grandTotal,
                    amount_paid:    parseFloat(this.amountPaid) || 0,
                    payment_status: this.paymentStatus,
                    items:          this.lines.map(l => ({
                        product_id:    l.product_id,
                        unit:          l.unit,
                        quantity:      parseFloat(l.quantity),
                        base_quantity: parseFloat(l.base_quantity),
                        unit_cost:     parseFloat(l.unit_cost),
                        line_total:    l.line_total,
                    })),
                };

                const res = await fetch('/purchases', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify(payload),
                });

                if (!res.ok) {
                    const err = await res.json();
                    this.error = err.message ?? 'Failed to save purchase.';
                    return;
                }

                const purchase = await res.json();
                window.location.href = `/purchases/${purchase.id}`;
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
