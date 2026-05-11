@extends('layouts.app', ['title' => 'Edit Product'])

@section('content')
<div class="space-y-6">
    <x-page-header title="Edit Product" description="{{ $product->sku }} — {{ $product->name }}">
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

    <form method="POST" action="{{ route('products.update', $product) }}">
        @csrf
        @method('PATCH')
        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="space-y-5">
                <x-card title="Basic Info">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">Product name</label>
                            <input type="text" name="name" value="{{ old('name', $product->name) }}"
                                   class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">SKU</label>
                            <input type="text" value="{{ $product->sku }}" disabled
                                   class="h-9 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm font-mono text-slate-500 dark:border-slate-700 dark:bg-slate-800/50 dark:text-slate-400">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">Category</label>
                            <select name="category_id"
                                    class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                <option value="">— None —</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}" @selected(old('category_id', $product->category_id) == $cat->id)>{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </x-card>

                <x-card title="Units & Pricing">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">Base unit</label>
                            <input type="text" value="{{ $product->base_unit }}" disabled
                                   class="h-9 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm text-slate-500 dark:border-slate-700 dark:bg-slate-800/50 dark:text-slate-400">
                            <p class="mt-1 text-xs text-slate-400 dark:text-slate-500">Base unit cannot be changed after creation.</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">Default sale unit</label>
                            <input type="text" name="sale_unit" value="{{ old('sale_unit', $product->sale_unit) }}"
                                   class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">Base price (PKR)</label>
                            <input type="number" name="base_price" value="{{ old('base_price', $product->base_price) }}" min="0" step="0.01"
                                   class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">Cost price (PKR)</label>
                            <input type="number" name="cost_price" value="{{ old('cost_price', $product->cost_price) }}" min="0" step="0.01"
                                   class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">Reorder level</label>
                            <input type="number" name="reorder_level" value="{{ old('reorder_level', $product->reorder_level) }}" min="0" step="0.001"
                                   class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        </div>
                    </div>
                </x-card>

                @if($product->conversions->count())
                <x-card title="Conversions">
                    <div class="divide-y divide-slate-100 text-sm dark:divide-slate-800">
                        @foreach($product->conversions as $conv)
                        <div class="flex items-center justify-between py-2">
                            <span class="font-mono text-slate-700 dark:text-slate-300">1 {{ $conv->from_unit }} = {{ $conv->conversion_factor }} {{ $conv->to_unit }}</span>
                            <span class="text-xs text-slate-400 dark:text-slate-500">{{ $conv->rounding_mode }}</span>
                        </div>
                        @endforeach
                    </div>
                    <p class="mt-2 text-xs text-slate-400 dark:text-slate-500">Edit conversions via the database or seeder for now.</p>
                </x-card>
                @endif
            </div>

            <div class="space-y-4">
                <x-card title="Save">
                    <x-button variant="primary" type="submit" class="w-full justify-center">Save Changes</x-button>
                </x-card>

                @if($product->is_active)
                <x-card>
                    <form method="POST" action="{{ route('products.destroy', $product) }}"
                          onsubmit="return confirm('Deactivate {{ addslashes($product->name) }}? It will no longer appear in POS.')">
                        @csrf
                        @method('DELETE')
                        <x-button variant="danger" type="submit" class="w-full justify-center">Deactivate Product</x-button>
                    </form>
                </x-card>
                @else
                <div class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-700 dark:border-amber-800 dark:bg-amber-900/20 dark:text-amber-400">
                    This product is inactive and hidden from POS.
                    <form method="POST" action="{{ route('products.update', $product) }}" class="mt-2">
                        @csrf @method('PATCH')
                        <input type="hidden" name="is_active" value="1">
                        <button type="submit" class="font-medium underline">Reactivate</button>
                    </form>
                </div>
                @endif
            </div>
        </div>
    </form>
</div>
@endsection
