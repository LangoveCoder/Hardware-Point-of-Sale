@extends('layouts.app', ['title' => 'New Bundle'])

@section('content')
<div class="space-y-6" x-data="bundleForm()">

    <x-page-header title="New Bundle" description="Create a bundle by combining products sold together.">
        <x-slot:actions>
            <x-button variant="secondary" href="{{ route('bundles.index') }}">← Bundles</x-button>
        </x-slot:actions>
    </x-page-header>

    <form method="POST" action="{{ route('bundles.store') }}" @submit.prevent="submitForm()">
        @csrf

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">

            {{-- Left: details + components --}}
            <div class="space-y-5">

                <x-card title="Bundle Details">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">
                                Bundle name <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" x-model="name" required
                                   placeholder="e.g. Luxury Shower Set"
                                   class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">
                                Bundle code <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" x-model="code" required
                                   placeholder="e.g. SHOWER-LUX-001"
                                   class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm font-mono text-slate-900 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">
                                Bundle price (PKR) <span class="text-rose-500">*</span>
                            </label>
                            <input type="number" x-model="bundlePrice" min="0" step="0.01" required
                                   placeholder="0.00"
                                   class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </div>
                        <div class="flex items-end">
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                Component total: <span class="font-semibold text-slate-700 dark:text-slate-300" x-text="'PKR ' + componentTotal.toFixed(2)"></span>
                                <span x-show="savings > 0" class="ml-1 text-emerald-600 dark:text-emerald-400"
                                      x-text="'(saves PKR ' + savings.toFixed(2) + ')'"></span>
                            </p>
                        </div>
                    </div>
                </x-card>

                <x-card title="Add Components">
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

                    <div x-show="searchResults.length > 0"
                         class="mt-2 divide-y divide-slate-100 overflow-hidden rounded-lg border border-slate-200 bg-white shadow-md dark:divide-slate-700 dark:border-slate-700 dark:bg-slate-800">
                        <template x-for="product in searchResults" :key="product.id">
                            <button type="button" @click="addComponent(product)"
                                    class="flex w-full items-center gap-3 px-4 py-3 text-left hover:bg-indigo-50 dark:hover:bg-indigo-900/20">
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium text-slate-900 dark:text-slate-100" x-text="product.name"></p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400"
                                       x-text="product.sku + ' · ' + product.base_unit + ' · PKR ' + product.base_price"></p>
                                </div>
                            </button>
                        </template>
                    </div>

                    {{-- Component lines --}}
                    <div x-show="components.length > 0" class="mt-4 space-y-2">
                        <template x-for="(comp, idx) in components" :key="comp.product_id + '-' + idx">
                            <div class="flex items-center gap-3 rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 dark:border-slate-700 dark:bg-slate-800/50">
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-medium text-slate-900 dark:text-slate-100" x-text="comp.name"></p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400" x-text="comp.sku + ' · PKR ' + comp.unit_price + ' each'"></p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <label class="text-xs text-slate-500 dark:text-slate-400">Qty</label>
                                    <input type="number" x-model.number="comp.quantity" min="0.001" step="0.001"
                                           @change="recalcTotals()"
                                           class="h-8 w-20 rounded-md border border-slate-200 bg-white px-2 text-center text-sm text-slate-900 transition-colors focus:border-indigo-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                    <span class="text-xs text-slate-500 dark:text-slate-400" x-text="comp.unit"></span>
                                </div>
                                <button type="button" @click="removeComponent(idx)"
                                        class="ml-1 rounded p-1 text-slate-400 hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-900/20 dark:hover:text-rose-400">
                                    <span class="[&>svg]:h-4 [&>svg]:w-4" x-html="$icon('xMark')"></span>
                                </button>
                            </div>
                        </template>
                    </div>

                    <p x-show="components.length === 0" class="mt-3 text-center text-xs text-slate-400 dark:text-slate-500">
                        No components added yet. Search for products above.
                    </p>
                </x-card>
            </div>

            {{-- Right: summary + submit --}}
            <div class="space-y-4">
                <x-card title="Summary">
                    <dl class="space-y-3 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-slate-500 dark:text-slate-400">Components</dt>
                            <dd class="font-medium text-slate-900 dark:text-slate-100" x-text="components.length + ' item(s)'"></dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-slate-500 dark:text-slate-400">Component total</dt>
                            <dd class="font-medium text-slate-900 dark:text-slate-100" x-text="'PKR ' + componentTotal.toFixed(2)"></dd>
                        </div>
                        <div class="flex justify-between border-t border-slate-100 pt-3 dark:border-slate-800">
                            <dt class="font-semibold text-slate-700 dark:text-slate-300">Bundle price</dt>
                            <dd class="font-semibold text-indigo-700 dark:text-indigo-400" x-text="'PKR ' + (parseFloat(bundlePrice) || 0).toFixed(2)"></dd>
                        </div>
                        <div x-show="savings > 0" class="flex justify-between text-emerald-600 dark:text-emerald-400">
                            <dt class="text-xs">Customer saves</dt>
                            <dd class="text-xs font-medium" x-text="'PKR ' + savings.toFixed(2)"></dd>
                        </div>
                    </dl>
                </x-card>

                <div x-show="error" class="rounded-lg border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700 dark:border-rose-800 dark:bg-rose-900/20 dark:text-rose-400" x-text="error"></div>

                <x-button variant="primary" type="submit" :disabled="false"
                          class="w-full justify-center" x-bind:disabled="submitting">
                    <span x-show="!submitting">Create Bundle</span>
                    <span x-show="submitting">Saving…</span>
                </x-button>
            </div>
        </div>
    </form>
</div>

@push('scripts')
<script>
function bundleForm() {
    return {
        name: '',
        code: '',
        bundlePrice: '',
        components: [],
        searchQuery: '',
        searchResults: [],
        submitting: false,
        error: '',

        get componentTotal() {
            return this.components.reduce((sum, c) => sum + (c.unit_price * c.quantity), 0);
        },
        get savings() {
            return Math.max(this.componentTotal - (parseFloat(this.bundlePrice) || 0), 0);
        },

        recalcTotals() {},

        async searchProducts() {
            if (this.searchQuery.length < 1) { this.searchResults = []; return; }
            const res = await fetch(`/products/search?q=${encodeURIComponent(this.searchQuery)}&limit=10`, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            this.searchResults = res.ok ? await res.json() : [];
        },

        addComponent(product) {
            const existing = this.components.find(c => c.product_id === product.id);
            if (existing) { existing.quantity += 1; this.searchResults = []; return; }
            this.components.push({
                product_id: product.id,
                name:       product.name,
                sku:        product.sku,
                unit:       product.base_unit,
                unit_price: parseFloat(product.base_price),
                quantity:   1,
            });
            this.searchResults = [];
            this.searchQuery = '';
        },

        removeComponent(idx) {
            this.components.splice(idx, 1);
        },

        async submitForm() {
            this.error = '';
            if (!this.name || !this.code || !this.bundlePrice) {
                this.error = 'Name, code, and price are required.'; return;
            }
            if (this.components.length === 0) {
                this.error = 'Add at least one component product.'; return;
            }
            this.submitting = true;
            try {
                const res = await fetch('{{ route('bundles.store') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        name: this.name,
                        code: this.code,
                        bundle_price: parseFloat(this.bundlePrice),
                        components: this.components.map(c => ({
                            product_id: c.product_id,
                            quantity:   c.quantity,
                            unit:       c.unit,
                        })),
                    }),
                });
                if (res.ok) {
                    window.location.href = '{{ route('bundles.index') }}';
                } else {
                    const body = await res.json();
                    this.error = body.message || (body.errors ? Object.values(body.errors).flat().join(' ') : 'Failed to create bundle.');
                }
            } catch (e) {
                this.error = 'Network error. Please try again.';
            } finally {
                this.submitting = false;
            }
        },
    };
}
</script>
@endpush
@endsection
