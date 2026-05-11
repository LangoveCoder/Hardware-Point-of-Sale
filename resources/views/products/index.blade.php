@extends('layouts.app', ['title' => 'Products'])

@section('content')
<div class="space-y-5">
    <x-page-header title="Products" description="Manage your product catalogue.">
        <x-slot:actions>
            <x-button variant="primary" icon="plus" href="{{ route('products.create') }}">Add Product</x-button>
        </x-slot:actions>
    </x-page-header>

    {{-- Filters --}}
    <form method="GET" action="{{ route('products.index') }}" class="flex flex-wrap gap-2">
        <input type="text" name="q" value="{{ request('q') }}"
               placeholder="Search name or SKU…"
               class="h-9 rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-700 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:placeholder-slate-500">
        <select name="category"
                class="h-9 rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-700 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
            <option value="">All categories</option>
            @foreach($categories as $cat)
                <option value="{{ $cat->id }}" @selected(request('category') == $cat->id)>{{ $cat->name }}</option>
            @endforeach
        </select>
        <select name="type"
                class="h-9 rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-700 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
            <option value="">All types</option>
            <option value="simple"      @selected(request('type') === 'simple')>Simple</option>
            <option value="measured"    @selected(request('type') === 'measured')>Measured</option>
            <option value="convertible" @selected(request('type') === 'convertible')>Convertible</option>
            <option value="bundle"      @selected(request('type') === 'bundle')>Bundle</option>
        </select>
        <button type="submit"
                class="inline-flex h-9 items-center gap-2 rounded-lg bg-indigo-600 px-4 text-sm font-medium text-white shadow-sm hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-600">
            Filter
        </button>
    </form>

    {{-- Table --}}
    <x-card padding="none">
        @if($products->isEmpty())
            <div class="p-6">
                <x-empty-state icon="cube" title="No products found" description="Try adjusting your filters." />
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-100 text-left dark:border-slate-800">
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">SKU</th>
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Name</th>
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Category</th>
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Type</th>
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Base Unit</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Price (PKR)</th>
                            <th class="px-5 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($products as $product)
                        <tr class="transition-colors hover:bg-slate-50/70 dark:hover:bg-slate-800/50">
                            <td class="px-5 py-3 font-mono text-xs text-slate-500 dark:text-slate-400">{{ $product->sku }}</td>
                            <td class="px-5 py-3 font-medium text-slate-900 dark:text-slate-100">{{ $product->name }}</td>
                            <td class="px-5 py-3 text-slate-600 dark:text-slate-400">{{ $product->category?->name ?? '—' }}</td>
                            <td class="px-5 py-3">
                                @php
                                    $typeStyles = [
                                        'simple'      => 'bg-slate-50 text-slate-700 ring-slate-500/20 dark:bg-slate-800 dark:text-slate-300 dark:ring-slate-500/30',
                                        'measured'    => 'bg-sky-50 text-sky-700 ring-sky-500/20 dark:bg-sky-900/30 dark:text-sky-300 dark:ring-sky-500/30',
                                        'convertible' => 'bg-indigo-50 text-indigo-700 ring-indigo-500/20 dark:bg-indigo-900/30 dark:text-indigo-300 dark:ring-indigo-500/30',
                                        'bundle'      => 'bg-purple-50 text-purple-700 ring-purple-500/20 dark:bg-purple-900/30 dark:text-purple-300 dark:ring-purple-500/30',
                                    ];
                                    $style = $typeStyles[$product->product_type] ?? $typeStyles['simple'];
                                @endphp
                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $style }}">
                                    {{ ucfirst($product->product_type) }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-slate-600 dark:text-slate-400">{{ $product->base_unit }}</td>
                            <td class="px-5 py-3 text-right font-mono font-semibold tabular-nums text-slate-900 dark:text-slate-100">
                                {{ number_format($product->base_price, 2) }}
                            </td>
                            <td class="px-5 py-3 text-right">
                                <a href="{{ route('products.edit', $product) }}"
                                   class="text-xs font-medium text-indigo-600 hover:underline dark:text-indigo-400">Edit</a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-5 py-3 dark:border-slate-800">
                {{ $products->links() }}
            </div>
        @endif
    </x-card>
</div>
@endsection
