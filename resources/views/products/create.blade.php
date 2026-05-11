@extends('layouts.app', ['title' => 'New Product'])

@section('content')
<div class="space-y-6">
    <x-page-header title="New Product" description="Add a product to the catalogue.">
        <x-slot:actions>
            <x-button variant="secondary" href="{{ route('products.index') }}">← Products</x-button>
        </x-slot:actions>
    </x-page-header>

    @if($errors->any())
        <x-alert type="error">
            <ul class="list-disc pl-4 text-sm">
                @foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach
            </ul>
        </x-alert>
    @endif

    <form method="POST" action="{{ route('products.store') }}">
        @csrf
        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="space-y-5">
                <x-card title="Basic Info">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">
                                Product name <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" name="name" value="{{ old('name') }}" required
                                   class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">SKU</label>
                            <input type="text" name="sku" value="{{ old('sku') }}"
                                   placeholder="Auto-generated if blank"
                                   class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm font-mono text-slate-900 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">Barcode</label>
                            <input type="text" name="barcode" value="{{ old('barcode') }}"
                                   class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm font-mono text-slate-900 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">Category</label>
                            <select name="category_id"
                                    class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                <option value="">— None —</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}" @selected(old('category_id') == $cat->id)>{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">
                                Product type <span class="text-rose-500">*</span>
                            </label>
                            <select name="product_type" required
                                    class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                <option value="simple"      @selected(old('product_type','simple') === 'simple')>Simple</option>
                                <option value="measured"    @selected(old('product_type') === 'measured')>Measured</option>
                                <option value="convertible" @selected(old('product_type') === 'convertible')>Convertible</option>
                            </select>
                        </div>
                    </div>
                </x-card>

                <x-card title="Units & Pricing">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">
                                Base unit <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" name="base_unit" value="{{ old('base_unit','piece') }}" required
                                   placeholder="piece / sqft / metre / litre…"
                                   class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">Default sale unit</label>
                            <input type="text" name="sale_unit" value="{{ old('sale_unit') }}"
                                   placeholder="Leave blank to use base unit"
                                   class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">
                                Base price (PKR) <span class="text-rose-500">*</span>
                            </label>
                            <input type="number" name="base_price" value="{{ old('base_price') }}" min="0" step="0.01" required
                                   class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">Cost price (PKR)</label>
                            <input type="number" name="cost_price" value="{{ old('cost_price') }}" min="0" step="0.01"
                                   class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">Reorder level</label>
                            <input type="number" name="reorder_level" value="{{ old('reorder_level', 0) }}" min="0" step="0.001"
                                   class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </div>
                    </div>
                </x-card>
            </div>

            <div>
                <x-card title="Save">
                    <x-button variant="primary" type="submit" class="w-full justify-center">Create Product</x-button>
                </x-card>
            </div>
        </div>
    </form>
</div>
@endsection
