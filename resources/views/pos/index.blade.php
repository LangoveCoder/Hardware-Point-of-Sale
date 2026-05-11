@extends('layouts.app', ['title' => 'POS'])

@section('content')
<div x-data="posCart()" class="space-y-4">

    {{-- Header --}}
    <x-page-header title="Point of Sale" description="Search or scan a product, enter measurement, then checkout.">
        <x-slot:actions>
            <span x-show="itemCount > 0"
                  class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-50 px-3 py-1.5 text-sm font-medium text-indigo-700 ring-1 ring-inset ring-indigo-500/20 dark:bg-indigo-900/30 dark:text-indigo-300 dark:ring-indigo-500/30">
                <span x-text="itemCount"></span> item<span x-show="itemCount !== 1">s</span>
            </span>
            <x-button variant="danger" icon="xCircle" x-show="itemCount > 0" @click="clearCart()">Clear</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-4 xl:grid-cols-[minmax(0,1fr)_22rem]">

        {{-- ── LEFT COLUMN ─────────────────────────────────────────────── --}}
        <div class="space-y-4">

            {{-- ── Search bar ──────────────────────────────────────────── --}}
            <x-card>
                <div class="flex gap-2">
                    <label class="relative flex-1">
                        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400 [&>svg]:h-4 [&>svg]:w-4"
                              x-html="$icon('magnifyingGlass')"></span>
                        <input type="text"
                               x-model="query"
                               @input.debounce.300ms="runSearch()"
                               @keydown.enter.prevent="searchResults.length === 1 && selectProduct(searchResults[0])"
                               placeholder="Search SKU, barcode, or product name…"
                               class="h-9 w-full rounded-lg border border-slate-200 bg-white pl-9 pr-8 text-sm text-slate-900 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:placeholder:text-slate-500"
                               autocomplete="off">
                        <span x-show="searching" class="pointer-events-none absolute inset-y-0 right-3 flex items-center">
                            <svg class="h-4 w-4 animate-spin text-indigo-500" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/>
                            </svg>
                        </span>
                    </label>
                    <button type="button" @click="lookupBarcode(query)"
                            class="inline-flex h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                        <span class="h-4 w-4 [&>svg]:h-4 [&>svg]:w-4" x-html="$icon('queueList')"></span>
                        Scan
                    </button>
                </div>

                <p x-show="searchError" x-text="searchError" class="mt-2 text-sm text-rose-600 dark:text-rose-400"></p>

                {{-- Search results --}}
                <div x-show="searchResults.length > 0 || bundleResults.length > 0"
                     class="mt-2 divide-y divide-slate-100 overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-lg dark:border-slate-800 dark:bg-slate-900">

                    {{-- Bundle results (shown first with a label) --}}
                    <template x-if="bundleResults.length > 0">
                        <div>
                            <p class="bg-purple-50 px-4 py-1.5 text-xs font-semibold uppercase tracking-wider text-purple-600 dark:bg-purple-900/20 dark:text-purple-400">Bundles</p>
                            <template x-for="bundle in bundleResults" :key="'b-' + bundle.id">
                                <button type="button" @click="selectBundle(bundle)"
                                        class="flex w-full items-center gap-3 px-4 py-3 text-left transition-colors hover:bg-purple-50 focus:bg-purple-50 focus:outline-none dark:hover:bg-purple-900/10">
                                    <span :class="bundle.out_of_stock ? 'bg-rose-50 text-rose-700 ring-rose-600/20' : 'bg-purple-50 text-purple-700 ring-purple-500/20'"
                                          class="shrink-0 inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold ring-1 ring-inset">
                                        <span x-show="bundle.out_of_stock">Out</span>
                                        <span x-show="!bundle.out_of_stock" x-text="bundle.available_sets + ' sets'"></span>
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-medium text-slate-900 dark:text-slate-100" x-text="bundle.name"></p>
                                        <p class="text-xs text-slate-500 dark:text-slate-400" x-text="bundle.code + ' · ' + bundle.components.length + ' components'"></p>
                                    </div>
                                    <span class="shrink-0 font-mono text-sm font-semibold tabular-nums text-slate-900 dark:text-slate-100"
                                          x-text="$pkr(bundle.bundle_price)"></span>
                                </button>
                            </template>
                        </div>
                    </template>

                    {{-- Product results --}}
                    <template x-if="searchResults.length > 0">
                        <div>
                            <p x-show="bundleResults.length > 0"
                               class="bg-slate-50 px-4 py-1.5 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:bg-slate-800/50 dark:text-slate-400">Products</p>
                            <template x-for="product in searchResults" :key="'p-' + product.id">
                                <button type="button" @click="selectProduct(product)"
                                        class="flex w-full items-center gap-3 px-4 py-3 text-left transition-colors hover:bg-indigo-50 focus:bg-indigo-50 focus:outline-none dark:hover:bg-indigo-900/10">
                                    <span :class="{
                                            'bg-rose-50 text-rose-700 ring-rose-600/20':         product.out_of_stock,
                                            'bg-amber-50 text-amber-700 ring-amber-600/20':       product.low_stock && !product.out_of_stock,
                                            'bg-emerald-50 text-emerald-700 ring-emerald-600/20': !product.low_stock && !product.out_of_stock,
                                          }"
                                          class="shrink-0 inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold ring-1 ring-inset">
                                        <span x-show="product.out_of_stock">Out</span>
                                        <span x-show="!product.out_of_stock"
                                              x-text="product.stock.base_qty + ' ' + product.stock.base_unit"></span>
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-medium text-slate-900 dark:text-slate-100" x-text="product.name"></p>
                                        <p class="text-xs text-slate-500 dark:text-slate-400"
                                           x-text="product.sku + (product.category ? ' · ' + product.category : '')"></p>
                                    </div>
                                    <span class="shrink-0 font-mono text-sm font-semibold tabular-nums text-slate-900 dark:text-slate-100"
                                          x-text="$pkr(product.base_price)"></span>
                                </button>
                            </template>
                        </div>
                    </template>
                </div>
            </x-card>

            {{-- ── Product card + measurement calculator ───────────────── --}}
            <div x-show="selectedProduct" x-cloak>
                <x-card>
                    {{-- Product info row --}}
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0 flex-1">
                            <p class="text-base font-semibold text-slate-900 dark:text-slate-100" x-text="selectedProduct?.name"></p>
                            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400"
                               x-text="selectedProduct?.sku + (selectedProduct?.category ? ' · ' + selectedProduct?.category : '')"></p>
                            <div class="mt-2 flex flex-wrap gap-2">
                                <span class="inline-flex items-center rounded-full bg-slate-50 px-2.5 py-1 text-xs font-medium text-slate-700 ring-1 ring-inset ring-slate-500/20 dark:bg-slate-800 dark:text-slate-300 dark:ring-slate-500/30">
                                    Stock: <span class="ml-1" x-text="selectedProduct?.stock?.base_qty + ' ' + selectedProduct?.stock?.base_unit"></span>
                                </span>
                                <template x-if="selectedProduct?.stock?.sale_unit && selectedProduct?.stock?.sale_unit !== selectedProduct?.stock?.base_unit">
                                    <span class="inline-flex items-center rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700 ring-1 ring-inset ring-indigo-500/20 dark:bg-indigo-900/30 dark:text-indigo-300 dark:ring-indigo-500/30">
                                        ≈ <span class="ml-1" x-text="selectedProduct?.stock?.sale_qty + ' ' + selectedProduct?.stock?.sale_unit"></span>
                                    </span>
                                </template>
                                <span x-show="selectedProduct?.low_stock && !selectedProduct?.out_of_stock"
                                      class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700 ring-1 ring-inset ring-amber-600/20 dark:bg-amber-900/30 dark:text-amber-300 dark:ring-amber-500/30">Low stock</span>
                                <span x-show="selectedProduct?.out_of_stock"
                                      class="inline-flex items-center rounded-full bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700 ring-1 ring-inset ring-rose-600/20 dark:bg-rose-900/30 dark:text-rose-300 dark:ring-rose-500/30">Out of stock</span>
                            </div>
                        </div>
                        <div class="text-right">
                            <p class="font-mono text-lg font-bold tabular-nums text-slate-900 dark:text-slate-100" x-text="$pkr(selectedProduct?.base_price)"></p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">per <span x-text="selectedProduct?.base_unit"></span></p>
                        </div>
                    </div>

                    <div class="mt-5 space-y-4">

                        {{-- ── Measurement input (measured / convertible products) ── --}}
                        <div x-show="isMeasuredProduct">
                            <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                                Measurement Calculator
                            </p>
                            <div class="grid gap-3 sm:grid-cols-[1fr_9rem]">
                                {{-- Measurement amount --}}
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">Enter measurement</label>
                                    <input type="number"
                                           x-model="measureInput"
                                           x-ref="measureInput"
                                           min="0.001"
                                           step="any"
                                           placeholder="e.g. 120"
                                           @input.debounce.400ms="runCalculation()"
                                           @keydown.enter.prevent="runCalculation()"
                                           class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                </div>
                                {{-- Measurement unit --}}
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">Unit</label>
                                    <select x-model="measureUnit"
                                            @change="runCalculation()"
                                            class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                        <template x-for="unit in (selectedProduct?.available_units ?? [])" :key="unit">
                                            <option :value="unit" x-text="unit"></option>
                                        </template>
                                    </select>
                                </div>
                            </div>

                            {{-- Calculation result panel --}}
                            <div x-show="calcLoading" class="mt-3 flex items-center gap-2 text-sm text-slate-500 dark:text-slate-400">
                                <svg class="h-4 w-4 animate-spin text-indigo-500" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/>
                                </svg>
                                Calculating…
                            </div>

                            <p x-show="calcError" x-text="calcError" class="mt-2 text-sm text-rose-600 dark:text-rose-400"></p>

                            <div x-show="calcResult && !calcLoading"
                                 class="mt-3 rounded-xl border border-indigo-200/70 bg-indigo-50 px-4 py-3 dark:border-indigo-700/40 dark:bg-indigo-900/20">
                                <p class="text-xs font-semibold uppercase tracking-wider text-indigo-600 dark:text-indigo-400">Calculation</p>
                                <p class="mt-1 text-sm text-indigo-900 dark:text-indigo-200" x-text="calcResult?.breakdown"></p>
                                <div class="mt-2 flex items-center gap-3">
                                    <span class="text-xs text-indigo-600 dark:text-indigo-400">Suggested qty:</span>
                                    <span class="rounded-full bg-indigo-600 px-2.5 py-0.5 font-mono text-sm font-bold tabular-nums text-white dark:bg-indigo-500"
                                          x-text="calcResult?.suggested_qty + ' ' + calcResult?.to_unit"></span>
                                    <span x-show="!calcResult?.is_exact"
                                          class="text-xs text-amber-600 dark:text-amber-400">(rounded up)</span>
                                </div>
                            </div>
                        </div>

                        {{-- ── Final quantity + unit + notes ─────────────────── --}}
                        <div>
                            <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                                <span x-show="isMeasuredProduct">Final Quantity</span>
                                <span x-show="!isMeasuredProduct">Quantity</span>
                            </p>
                            <div class="grid gap-3 sm:grid-cols-[9rem_1fr_auto]">
                                {{-- Final qty --}}
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">
                                        Qty (<span x-text="addUnit || selectedProduct?.base_unit"></span>)
                                    </label>
                                    <input type="number"
                                           x-model="addQty"
                                           x-ref="qtyInput"
                                           :min="isMeasuredProduct ? '0.001' : '1'"
                                           :step="isMeasuredProduct ? 'any' : '1'"
                                           @input="checkOverride()"
                                           @keydown.enter.prevent="addToCart()"
                                           class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                </div>

                                {{-- Unit (simple products only) --}}
                                <div x-show="!isMeasuredProduct">
                                    <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">Unit</label>
                                    <select x-model="addUnit"
                                            class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                        <template x-for="unit in (selectedProduct?.available_units ?? [])" :key="unit">
                                            <option :value="unit" x-text="unit"></option>
                                        </template>
                                    </select>
                                </div>

                                {{-- Notes --}}
                                <div :class="isMeasuredProduct ? 'sm:col-span-1' : ''">
                                    <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">Notes</label>
                                    <input type="text"
                                           x-model="addNotes"
                                           placeholder="Optional"
                                           class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                </div>
                            </div>

                            {{-- Override reason --}}
                            <div x-show="showOverrideReason" class="mt-3">
                                <label class="mb-1 block text-xs font-medium text-amber-700 dark:text-amber-400">
                                    Override reason
                                    <span class="font-normal text-amber-600 dark:text-amber-500">(qty differs from calculated — reason optional)</span>
                                </label>
                                <input type="text"
                                       x-model="overrideReason"
                                       placeholder="e.g. Cutting waste, customer request…"
                                       class="h-9 w-full rounded-lg border border-amber-200 bg-amber-50 px-3 text-sm text-slate-900 placeholder:text-slate-400 transition-colors focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-500/15 dark:border-amber-700/50 dark:bg-amber-900/20 dark:text-slate-100">
                            </div>
                        </div>

                        {{-- Add to cart button --}}
                        <div class="flex items-center justify-between">
                            <button type="button" @click="clearSelection()"
                                    class="text-xs text-slate-400 hover:text-slate-600 dark:hover:text-slate-200">✕ Cancel</button>
                            <button type="button"
                                    @click="addToCart()"
                                    :disabled="!selectedProduct || parseFloat(addQty) <= 0 || selectedProduct?.out_of_stock"
                                    class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50 dark:bg-indigo-500 dark:hover:bg-indigo-600">
                                <span class="h-4 w-4 [&>svg]:h-4 [&>svg]:w-4" x-html="$icon('plus')"></span>
                                Add to Cart
                            </button>
                        </div>
                    </div>
                </x-card>
            </div>

            {{-- ── Bundle card ──────────────────────────────────────────── --}}
            <div x-show="selectedBundle" x-cloak>
                <x-card>
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2">
                                <span class="inline-flex items-center rounded-full bg-purple-50 px-2 py-0.5 text-xs font-semibold text-purple-700 ring-1 ring-inset ring-purple-500/20 dark:bg-purple-900/30 dark:text-purple-300 dark:ring-purple-500/30">Bundle</span>
                                <p class="text-base font-semibold text-slate-900 dark:text-slate-100" x-text="selectedBundle?.name"></p>
                            </div>
                            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400" x-text="selectedBundle?.code"></p>

                            {{-- Availability --}}
                            <div class="mt-3 flex flex-wrap gap-2">
                                <span :class="selectedBundle?.out_of_stock
                                        ? 'bg-rose-50 text-rose-700 ring-rose-600/20 dark:bg-rose-900/30 dark:text-rose-300 dark:ring-rose-500/30'
                                        : 'bg-emerald-50 text-emerald-700 ring-emerald-600/20 dark:bg-emerald-900/30 dark:text-emerald-300 dark:ring-emerald-500/30'"
                                      class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset">
                                    <span x-show="selectedBundle?.out_of_stock">Out of stock</span>
                                    <span x-show="!selectedBundle?.out_of_stock"
                                          x-text="selectedBundle?.available_sets + ' sets available'"></span>
                                </span>
                            </div>

                            {{-- Component breakdown --}}
                            <div class="mt-3">
                                <p class="mb-1.5 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Includes</p>
                                <div class="space-y-1">
                                    <template x-for="comp in (selectedBundle?.components ?? [])" :key="comp.product_id">
                                        <div class="flex items-center justify-between text-xs">
                                            <span class="text-slate-700 dark:text-slate-300">
                                                <span class="font-medium" x-text="comp.quantity + '×'"></span>
                                                <span x-text="' ' + comp.product_name"></span>
                                            </span>
                                            <span :class="comp.sufficient ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'"
                                                  class="font-medium"
                                                  x-text="comp.stock + ' ' + comp.unit + ' in stock'"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>

                        <div class="text-right">
                            <p class="font-mono text-lg font-bold tabular-nums text-slate-900 dark:text-slate-100" x-text="$pkr(selectedBundle?.bundle_price)"></p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">per set</p>
                        </div>
                    </div>

                    {{-- Quantity + add --}}
                    <div class="mt-5 flex items-end gap-3">
                        <div class="w-32">
                            <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">Sets</label>
                            <input type="number"
                                   x-model="bundleQty"
                                   x-ref="bundleQtyInput"
                                   min="1"
                                   step="1"
                                   @keydown.enter.prevent="addBundleToCart()"
                                   class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </div>
                        <div class="flex flex-1 items-center justify-between">
                            <button type="button" @click="clearSelection()"
                                    class="text-xs text-slate-400 hover:text-slate-600 dark:hover:text-slate-200">✕ Cancel</button>
                            <button type="button"
                                    @click="addBundleToCart()"
                                    :disabled="!selectedBundle || bundleQty <= 0 || selectedBundle?.out_of_stock"
                                    class="inline-flex items-center gap-2 rounded-lg bg-purple-600 px-5 py-2 text-sm font-semibold text-white shadow-sm hover:bg-purple-700 disabled:cursor-not-allowed disabled:opacity-50 dark:bg-purple-500 dark:hover:bg-purple-600">
                                <span class="h-4 w-4 [&>svg]:h-4 [&>svg]:w-4" x-html="$icon('plus')"></span>
                                Add Bundle
                            </button>
                        </div>
                    </div>
                </x-card>
            </div>

            {{-- ── Cart lines ───────────────────────────────────────────── --}}
            <x-card padding="none">
                <div class="border-b border-slate-100 px-5 py-3.5 dark:border-slate-800">
                    <h3 class="text-xs font-semibold uppercase tracking-widest text-slate-400 dark:text-slate-500">Cart</h3>
                </div>
                <div class="grid grid-cols-[minmax(0,1fr)_5rem_7rem_6rem_4rem] gap-2 border-b border-slate-100 px-5 py-2.5 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:border-slate-800 dark:text-slate-500">
                    <span>Item</span>
                    <span class="text-right">Qty</span>
                    <span class="text-right">Unit Price</span>
                    <span class="text-right">Total</span>
                    <span></span>
                </div>

                <div x-show="lines.length === 0" class="p-5">
                    <x-empty-state icon="shoppingCart" title="Cart is empty"
                                   description="Search or scan a product above to add items." />
                </div>

                <template x-for="(line, index) in lines" :key="index">
                    {{-- Hide component lines — they are inventory-only, not shown on receipt --}}
                    <div x-show="!line.is_component"
                         class="grid grid-cols-[minmax(0,1fr)_5rem_7rem_6rem_4rem] items-center gap-2 border-b border-slate-100 px-5 py-3 last:border-0 dark:border-slate-800">
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5">
                                {{-- Bundle badge --}}
                                <span x-show="line.is_bundle_header"
                                      class="shrink-0 inline-flex items-center rounded-full bg-purple-50 px-1.5 py-0.5 text-xs font-semibold text-purple-700 ring-1 ring-inset ring-purple-500/20 dark:bg-purple-900/30 dark:text-purple-300 dark:ring-purple-500/30">Bundle</span>
                                <p class="truncate text-sm font-medium text-slate-900 dark:text-slate-100" x-text="line.description"></p>
                            </div>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                <span x-text="line.sku"></span>
                                {{-- Bundle component summary --}}
                                <span x-show="line.is_bundle_header && line.components"
                                      class="ml-1 text-purple-600 dark:text-purple-400"
                                      x-text="'· ' + line.components"></span>
                                {{-- Measurement display --}}
                                <span x-show="line.measure_display"
                                      class="ml-1 text-indigo-600 dark:text-indigo-400"
                                      x-text="'(' + line.measure_display + ')'"></span>
                                <span x-show="line.notes && !line.is_bundle_header"
                                      class="ml-1 italic"
                                      x-text="'· ' + line.notes"></span>
                            </p>
                            {{-- Measurement override indicator --}}
                            <span x-show="line.calculated_quantity !== null && line.quantity !== line.calculated_quantity"
                                  class="mt-0.5 inline-flex items-center rounded-full bg-amber-50 px-1.5 py-0.5 text-xs font-semibold text-amber-700 ring-1 ring-inset ring-amber-600/20 dark:bg-amber-900/30 dark:text-amber-300 dark:ring-amber-500/30">
                                Qty override<span x-show="line.override_reason" x-text="': ' + line.override_reason"></span>
                            </span>
                            {{-- Price override indicator --}}
                            <span x-show="line.has_override"
                                  class="mt-0.5 inline-flex items-center rounded-full bg-rose-50 px-1.5 py-0.5 text-xs font-semibold text-rose-700 ring-1 ring-inset ring-rose-600/20 dark:bg-rose-900/30 dark:text-rose-300 dark:ring-rose-500/30">
                                Price override
                            </span>
                            <span x-show="line.out_of_stock"
                                  class="mt-0.5 inline-flex items-center rounded-full bg-rose-50 px-1.5 py-0.5 text-xs font-semibold text-rose-700 ring-1 ring-inset ring-rose-600/20 dark:bg-rose-900/30 dark:text-rose-300 dark:ring-rose-500/30">Out of stock</span>
                            <span x-show="line.low_stock && !line.out_of_stock"
                                  class="mt-0.5 inline-flex items-center rounded-full bg-amber-50 px-1.5 py-0.5 text-xs font-semibold text-amber-700 ring-1 ring-inset ring-amber-600/20 dark:bg-amber-900/30 dark:text-amber-300 dark:ring-amber-500/30">Low stock</span>
                        </div>

                        <div class="text-right">
                            <span class="font-mono text-sm font-medium tabular-nums text-slate-900 dark:text-slate-100" x-text="line.quantity"></span>
                            <span class="text-xs text-slate-500 dark:text-slate-400" x-text="' ' + line.unit"></span>
                        </div>
                        <div class="text-right font-mono text-sm tabular-nums text-slate-700 dark:text-slate-300" x-text="$pkr(line.unit_price)"></div>
                        <div class="text-right font-mono text-sm font-semibold tabular-nums text-slate-900 dark:text-slate-100" x-text="$pkr(line.line_total)"></div>

                        <div class="flex items-center justify-end gap-1">
                            <button type="button" @click="openEdit(index)"
                                    class="rounded-lg p-1 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-200">
                                <span class="h-4 w-4 [&>svg]:h-4 [&>svg]:w-4" x-html="$icon('pencil')"></span>
                            </button>
                            {{-- Price override button (not for bundle components) --}}
                            <button type="button"
                                    x-show="!line.is_component && line.line_type !== 'component'"
                                    @click="openOverride(index)"
                                    :class="line.has_override ? 'text-amber-500 hover:bg-amber-50 dark:hover:bg-amber-900/20' : 'text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-200'"
                                    class="rounded-lg p-1 transition-colors">
                                <span class="h-4 w-4 [&>svg]:h-4 [&>svg]:w-4" x-html="$icon('minus')"></span>
                            </button>
                            <button type="button" @click="removeLine(index)"
                                    class="rounded-lg p-1 text-slate-400 transition-colors hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-900/20 dark:hover:text-rose-400">
                                <span class="h-4 w-4 [&>svg]:h-4 [&>svg]:w-4" x-html="$icon('xMark')"></span>
                            </button>
                        </div>
                    </div>
                </template>
            </x-card>

        </div>{{-- end left column --}}

        {{-- ── RIGHT COLUMN ─────────────────────────────────────────────── --}}
        <aside class="space-y-4">

            <x-card>
                <div class="border-b border-slate-100 pb-3 dark:border-slate-800">
                    <h3 class="text-xs font-semibold uppercase tracking-widest text-slate-400 dark:text-slate-500">Summary</h3>
                </div>
                <div class="mt-3 space-y-2 text-sm">
                    <div class="flex justify-between">
                        <span class="text-slate-500 dark:text-slate-400">Subtotal</span>
                        <span class="font-mono font-medium tabular-nums" x-text="$pkr(subtotal)"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500 dark:text-slate-400">Discount</span>
                        <span class="font-mono font-medium tabular-nums text-rose-600 dark:text-rose-400" x-text="$pkr(discountTotal)"></span>
                    </div>
                    <div class="flex justify-between border-t border-slate-100 pt-2 text-base font-bold text-slate-950 dark:border-slate-800 dark:text-white">
                        <span>Total</span>
                        <span class="font-mono tabular-nums" x-text="$pkr(total)"></span>
                    </div>
                </div>
                <div class="mt-4 space-y-2">
                    <button type="button" :disabled="lines.length === 0"
                            @click="openCheckout()"
                            class="flex w-full items-center justify-center gap-2 rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50 dark:bg-emerald-500 dark:hover:bg-emerald-600">
                        <span class="h-5 w-5 [&>svg]:h-5 [&>svg]:w-5" x-html="$icon('receiptPercent')"></span>
                        Checkout
                    </button>
                    <button type="button" :disabled="lines.length === 0" @click="holdSale()"
                            class="relative flex w-full items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                        <span class="h-5 w-5 [&>svg]:h-5 [&>svg]:w-5" x-html="$icon('queueList')"></span>
                        Hold Sale
                    </button>
                    <button type="button" x-show="heldSales.length > 0" @click="showHeldSales = !showHeldSales"
                            class="flex w-full items-center justify-center gap-2 rounded-lg border border-amber-200 bg-amber-50 px-4 py-2 text-sm font-medium text-amber-700 transition-colors hover:bg-amber-100 dark:border-amber-700/50 dark:bg-amber-900/20 dark:text-amber-300 dark:hover:bg-amber-900/40">
                        <span class="h-4 w-4 [&>svg]:h-4 [&>svg]:w-4" x-html="$icon('queueList')"></span>
                        Held Sales (<span x-text="heldSales.length"></span>)
                    </button>

                    {{-- Held sales list --}}
                    <div x-show="showHeldSales" x-transition class="mt-1 space-y-1 rounded-lg border border-amber-200 bg-amber-50/80 p-2 dark:border-amber-700/40 dark:bg-amber-900/10">
                        <template x-for="(held, i) in heldSales" :key="held.id">
                            <div class="flex items-center justify-between gap-2 rounded-md bg-white px-3 py-2 text-xs shadow-sm dark:bg-slate-800">
                                <div class="min-w-0">
                                    <p class="font-medium text-slate-800 dark:text-slate-200">
                                        <span x-text="held.itemCount"></span> item(s) · PKR <span x-text="held.total.toFixed(2)"></span>
                                    </p>
                                    <p class="text-slate-500 dark:text-slate-400" x-text="held.savedAt"></p>
                                </div>
                                <div class="flex gap-2">
                                    <button type="button" @click="resumeHeld(i)"
                                            class="rounded px-2 py-1 text-xs font-medium text-emerald-700 hover:bg-emerald-50 dark:text-emerald-400 dark:hover:bg-emerald-900/30">
                                        Resume
                                    </button>
                                    <button type="button" @click="deleteHeld(i)"
                                            class="rounded px-2 py-1 text-xs font-medium text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-900/30">
                                        Discard
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </x-card>

            <x-card>
                <div class="border-b border-slate-100 pb-3 dark:border-slate-800">
                    <h3 class="text-xs font-semibold uppercase tracking-widest text-slate-400 dark:text-slate-500">Barcode</h3>
                </div>
                <div x-data="barcodePreview('HW-POS-0001')" class="mt-3 space-y-2">
                    <input type="text" x-model.debounce.250ms="value" placeholder="Enter SKU or barcode…"
                           class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:placeholder:text-slate-500">
                    <div class="rounded-lg border border-slate-100 bg-white p-2 dark:border-slate-800 dark:bg-slate-800/50">
                        <svg x-ref="barcode" class="h-14 w-full"></svg>
                    </div>
                </div>
            </x-card>

            <x-card>
                <div class="border-b border-slate-100 pb-3 dark:border-slate-800">
                    <h3 class="text-xs font-semibold uppercase tracking-widest text-slate-400 dark:text-slate-500">Offline Queue</h3>
                </div>
                <div class="mt-3 flex items-center justify-between rounded-lg bg-slate-50 px-4 py-3 text-sm dark:bg-slate-800/50">
                    <span class="font-medium text-slate-700 dark:text-slate-300">Pending sync</span>
                    <span class="rounded-lg bg-white px-2.5 py-1 font-mono font-semibold tabular-nums text-slate-900 ring-1 ring-slate-200 dark:bg-slate-700 dark:text-slate-100 dark:ring-slate-600">0</span>
                </div>
            </x-card>

        </aside>
    </div>

    {{-- ── Price override modal ───────────────────────────────────────────────── --}}
    <div x-show="overrideLineIndex !== null" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-sm"
         @keydown.escape.window="cancelOverride()">
        <div class="w-full max-w-sm rounded-2xl bg-white p-6 shadow-2xl dark:bg-slate-900" @click.stop>
            <h3 class="mb-1 text-base font-semibold text-slate-900 dark:text-white">Price Override</h3>
            <p class="mb-4 text-xs text-slate-500 dark:text-slate-400">
                Max discount: <span x-text="maxDiscountPct === Infinity ? 'Unlimited (Admin)' : maxDiscountPct + '%'"></span>
            </p>

            <template x-if="overrideLineIndex !== null">
                <div class="space-y-4">
                    <p class="text-sm font-medium text-slate-700 dark:text-slate-300" x-text="lines[overrideLineIndex]?.description"></p>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">Original Price</label>
                            <div class="flex h-9 items-center rounded-lg border border-slate-100 bg-slate-50 px-3 font-mono text-sm text-slate-500 dark:border-slate-800 dark:bg-slate-800 dark:text-slate-400"
                                 x-text="$pkr(lines[overrideLineIndex]?.original_unit_price || lines[overrideLineIndex]?.unit_price)"></div>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">New Price (per unit)</label>
                            <input type="number" x-model="overrideNewPrice" min="0" step="0.01"
                                   @keydown.enter.prevent="applyOverride()"
                                   class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm transition-colors hover:border-slate-300 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </div>
                    </div>

                    {{-- Live discount preview --}}
                    <template x-if="overrideLineIndex !== null && overrideNewPrice !== ''">
                        <div class="rounded-xl border border-amber-200/70 bg-amber-50 px-3 py-2 text-xs text-amber-800 dark:border-amber-700/40 dark:bg-amber-900/20 dark:text-amber-300">
                            Discount:
                            <span x-text="$pkr((lines[overrideLineIndex]?.original_unit_price || lines[overrideLineIndex]?.unit_price) - parseFloat(overrideNewPrice || 0))"></span>
                            per unit
                            (<span x-text="(((lines[overrideLineIndex]?.original_unit_price || lines[overrideLineIndex]?.unit_price) - parseFloat(overrideNewPrice || 0)) / (lines[overrideLineIndex]?.original_unit_price || lines[overrideLineIndex]?.unit_price) * 100).toFixed(1)"></span>%)
                        </div>
                    </template>

                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">Reason <span class="font-normal text-slate-400 dark:text-slate-500">(optional)</span></label>
                        <input type="text" x-model="overrideNewReason" placeholder="e.g. Bulk discount, loyal customer…"
                               class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:placeholder:text-slate-500">
                    </div>

                    <p x-show="overrideError" x-text="overrideError" class="text-xs text-rose-600 dark:text-rose-400"></p>

                    <div class="flex gap-2 pt-1">
                        <button type="button" @click="applyOverride()"
                                class="flex-1 rounded-lg bg-amber-500 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-amber-600">Apply</button>
                        <button type="button" @click="cancelOverride()"
                                class="flex-1 rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">Cancel</button>
                    </div>
                </div>
            </template>
        </div>
    </div>

    {{-- ── Checkout modal ──────────────────────────────────────────────────────── --}}
    <div x-show="checkoutOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-sm"
         @keydown.escape.window="closeCheckout()">
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl dark:bg-slate-900" @click.stop>
            <h3 class="mb-4 text-base font-semibold text-slate-900 dark:text-white"
                x-text="paymentType === 'credit' ? 'Credit Checkout' : 'Cash Checkout'"></h3>

            <div class="space-y-4">
                {{-- Order total --}}
                <div class="rounded-xl bg-slate-50 px-4 py-3 dark:bg-slate-800/50">
                    <div class="flex justify-between text-sm">
                        <span class="text-slate-500 dark:text-slate-400">Subtotal</span>
                        <span class="font-mono tabular-nums" x-text="$pkr(subtotal)"></span>
                    </div>
                    <div class="flex justify-between text-sm" x-show="discountTotal > 0">
                        <span class="text-slate-500 dark:text-slate-400">Discount</span>
                        <span class="font-mono tabular-nums text-rose-600 dark:text-rose-400" x-text="'- ' + $pkr(discountTotal)"></span>
                    </div>
                    <div class="mt-2 flex justify-between border-t border-slate-200 pt-2 text-base font-bold dark:border-slate-700">
                        <span class="text-slate-900 dark:text-white">Total</span>
                        <span class="font-mono tabular-nums text-slate-900 dark:text-white" x-text="$pkr(total)"></span>
                    </div>
                </div>

                {{-- Payment type toggle --}}
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" @click="paymentType = 'cash'"
                            :class="paymentType === 'cash' ? 'bg-emerald-600 text-white shadow-sm' : 'bg-white text-slate-700 border border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700'"
                            class="rounded-lg px-4 py-2 text-sm font-semibold transition-colors">Cash</button>
                    <button type="button" @click="paymentType = 'credit'; selectedCustomer = null; customerQuery = ''; customerResults = []"
                            :class="paymentType === 'credit' ? 'bg-rose-600 text-white shadow-sm' : 'bg-white text-slate-700 border border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700'"
                            class="rounded-lg px-4 py-2 text-sm font-semibold transition-colors">On Credit</button>
                </div>

                {{-- Credit: customer search --}}
                <div x-show="paymentType === 'credit'">
                    <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">Customer <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <input type="text" x-model="customerQuery"
                               @input.debounce.300ms="searchCustomers()"
                               placeholder="Search customer name or phone…"
                               class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-rose-500 focus:outline-none focus:ring-2 focus:ring-rose-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:placeholder:text-slate-500">
                        <div x-show="customerResults.length > 0"
                             class="absolute z-10 mt-1 w-full overflow-hidden rounded-xl border border-slate-200 bg-white shadow-lg dark:border-slate-700 dark:bg-slate-900">
                            <template x-for="c in customerResults" :key="c.id">
                                <button type="button" @click="selectCustomer(c)"
                                        class="flex w-full items-center justify-between px-4 py-2.5 text-left text-sm transition-colors hover:bg-rose-50 dark:hover:bg-rose-900/10">
                                    <span class="font-medium text-slate-900 dark:text-slate-100" x-text="c.name"></span>
                                    <span class="text-xs text-slate-500 dark:text-slate-400" x-text="c.phone ?? ''"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                    <p x-show="selectedCustomer" class="mt-1.5 text-xs text-emerald-600 dark:text-emerald-400">
                        Selected: <span class="font-semibold" x-text="selectedCustomer?.name"></span>
                    </p>
                </div>

                {{-- Cash: customer name (optional walk-in) --}}
                <div x-show="paymentType === 'cash'">
                    <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">Customer name <span class="font-normal text-slate-400 dark:text-slate-500">(optional)</span></label>
                    <input type="text" x-model="customerName" placeholder="Walk-in customer"
                           class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:placeholder:text-slate-500">
                </div>

                {{-- Cash: amount paid --}}
                <div x-show="paymentType === 'cash'">
                    <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">Amount received (PKR)</label>
                    <input type="number" x-model="amountPaid" min="0" step="0.01"
                           @keydown.enter.prevent="submitCheckout()"
                           class="h-12 w-full rounded-lg border border-slate-200 bg-white px-3 font-mono text-lg font-semibold tabular-nums text-slate-900 transition-colors hover:border-slate-300 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                </div>

                {{-- Change due (cash only) --}}
                <div x-show="paymentType === 'cash' && amountPaidValid && changeDue > 0"
                     class="rounded-xl bg-emerald-50 px-4 py-3 text-center ring-1 ring-inset ring-emerald-600/20 dark:bg-emerald-900/20 dark:ring-emerald-500/30">
                    <p class="text-xs font-semibold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Change Due</p>
                    <p class="mt-1 font-mono text-2xl font-bold tabular-nums text-emerald-700 dark:text-emerald-300" x-text="$pkr(changeDue)"></p>
                </div>

                <p x-show="paymentType === 'cash' && !amountPaidValid && amountPaid !== ''"
                   class="text-xs text-rose-600 dark:text-rose-400">Amount received must be at least <span x-text="$pkr(total)"></span>.</p>

                <p x-show="checkoutError" x-text="checkoutError" class="text-xs text-rose-600 dark:text-rose-400"></p>

                <div class="flex gap-2 pt-1">
                    <button type="button" @click="submitCheckout()"
                            :disabled="!amountPaidValid || checkoutLoading"
                            class="flex-1 rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50 dark:bg-emerald-500 dark:hover:bg-emerald-600">
                        <span x-show="!checkoutLoading">Complete Sale</span>
                        <span x-show="checkoutLoading">Processing…</span>
                    </button>
                    <button type="button" @click="closeCheckout()"
                            :disabled="checkoutLoading"
                            class="rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 disabled:opacity-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">Cancel</button>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Receipt panel ───────────────────────────────────────────────────────── --}}
    <div x-show="showReceipt" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-sm"
         @keydown.escape.window="newSale()">
        <div class="w-full max-w-sm rounded-2xl bg-white shadow-2xl dark:bg-slate-900" @click.stop>
            <div class="p-6">
                {{-- Store header --}}
                <div class="mb-4 text-center">
                    <p class="text-base font-bold text-slate-900 dark:text-white">MeasurePOS</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Hardware Store</p>
                    <div x-show="completedSale?.offline"
                         class="mt-2 rounded-xl border border-amber-200/70 bg-amber-50 px-3 py-2 text-xs font-medium text-amber-700 dark:border-amber-700/40 dark:bg-amber-900/20 dark:text-amber-300">
                        Saved offline — will sync automatically when online.
                    </div>
                    <p class="mt-2 font-mono text-xs text-slate-400 dark:text-slate-500">
                        Invoice: <span x-text="completedSale?.reference"></span>
                    </p>
                    <p class="font-mono text-xs text-slate-400 dark:text-slate-500">
                        <span x-text="completedSale?.sold_at ? new Date(completedSale.sold_at).toLocaleString('en-PK') : ''"></span>
                    </p>
                    <p x-show="completedSale?.customer_name" class="text-xs text-slate-500 dark:text-slate-400"
                       x-text="'Customer: ' + completedSale?.customer_name"></p>
                </div>

                {{-- Line items --}}
                <div class="divide-y divide-slate-100 border-t border-slate-100 dark:divide-slate-800 dark:border-slate-800">
                    <template x-for="item in (completedSale?.items ?? []).filter(i => i.line_type !== 'component')" :key="item.id">
                        <div class="py-2">
                            <div class="flex justify-between text-sm">
                                <span class="font-medium text-slate-900 dark:text-slate-100" x-text="item.description"></span>
                                <span class="font-mono font-semibold tabular-nums" x-text="$pkr(item.line_total)"></span>
                            </div>
                            <div class="flex justify-between text-xs text-slate-500 dark:text-slate-400">
                                <span x-text="item.quantity + ' ' + item.unit + ' × ' + $pkr(item.unit_price)"></span>
                                {{-- Override marker --}}
                                <span x-show="item.original_unit_price && item.unit_price !== item.original_unit_price"
                                      class="text-amber-600 dark:text-amber-400">* Price adjusted</span>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- Totals --}}
                <div class="mt-3 space-y-1 border-t border-slate-100 pt-3 text-sm dark:border-slate-800">
                    <div class="flex justify-between">
                        <span class="text-slate-500 dark:text-slate-400">Subtotal</span>
                        <span class="font-mono tabular-nums" x-text="$pkr(completedSale?.subtotal)"></span>
                    </div>
                    <div class="flex justify-between" x-show="completedSale?.discount_total > 0">
                        <span class="text-slate-500 dark:text-slate-400">Discount</span>
                        <span class="font-mono tabular-nums text-rose-600 dark:text-rose-400" x-text="'- ' + $pkr(completedSale?.discount_total)"></span>
                    </div>
                    <div class="flex justify-between border-t border-slate-100 pt-2 text-base font-bold dark:border-slate-800">
                        <span class="text-slate-900 dark:text-white">Total</span>
                        <span class="font-mono tabular-nums text-slate-900 dark:text-white" x-text="$pkr(completedSale?.total)"></span>
                    </div>
                    <div class="flex justify-between text-sm" x-show="completedSale?.payment_method !== 'credit'">
                        <span class="text-slate-500 dark:text-slate-400">Cash received</span>
                        <span class="font-mono tabular-nums" x-text="$pkr(completedSale?.amount_paid)"></span>
                    </div>
                    <div class="flex justify-between text-sm font-semibold text-emerald-700 dark:text-emerald-400" x-show="completedSale?.change_due > 0 && completedSale?.payment_method !== 'credit'">
                        <span>Change</span>
                        <span class="font-mono tabular-nums" x-text="$pkr(completedSale?.change_due)"></span>
                    </div>
                    <div class="flex justify-between text-sm font-semibold text-rose-600 dark:text-rose-400" x-show="completedSale?.payment_method === 'credit'">
                        <span>Charged to account</span>
                        <span class="font-mono tabular-nums" x-text="$pkr(completedSale?.total)"></span>
                    </div>
                </div>

                <p class="mt-4 text-center text-xs text-slate-400 dark:text-slate-500">Thank you for your business!</p>
            </div>

            <div class="flex gap-2 border-t border-slate-100 p-4 dark:border-slate-800">
                <button type="button" @click="newSale()"
                        class="flex-1 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-600">
                    New Sale
                </button>
                <button type="button" onclick="window.print()"
                        class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                    Print
                </button>
            </div>
        </div>
    </div>

</div>
@endsection
