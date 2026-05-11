@extends('layouts.app', ['title' => 'Bundles'])

@section('content')
<div class="space-y-6">
    <x-page-header title="Bundles" description="Manage product bundles and their component makeup.">
        <x-slot:actions>
            <x-button variant="primary" icon="plus" href="{{ route('bundles.create') }}">New Bundle</x-button>
        </x-slot:actions>
    </x-page-header>

    <x-card padding="none">
        @if($bundles->isEmpty())
            <div class="p-6">
                <x-empty-state icon="cube" title="No bundles yet" description="Create your first bundle to sell sets of products together." />
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-100 text-left dark:border-slate-800">
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Code</th>
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Name</th>
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Components</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Price (PKR)</th>
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Status</th>
                            <th class="px-5 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($bundles as $bundle)
                        <tr class="transition-colors hover:bg-slate-50/70 dark:hover:bg-slate-800/50 {{ $bundle->is_active ? '' : 'opacity-50' }}">
                            <td class="px-5 py-3 font-mono text-xs text-slate-600 dark:text-slate-400">{{ $bundle->code }}</td>
                            <td class="px-5 py-3 font-medium text-slate-900 dark:text-slate-100">{{ $bundle->name }}</td>
                            <td class="px-5 py-3 text-slate-600 dark:text-slate-400">
                                {{ $bundle->items->count() }} item{{ $bundle->items->count() !== 1 ? 's' : '' }}
                                <span class="ml-1 text-xs text-slate-400 dark:text-slate-500">
                                    ({{ $bundle->items->map(fn($i) => $i->product?->name)->filter()->join(', ') }})
                                </span>
                            </td>
                            <td class="px-5 py-3 text-right font-mono font-medium tabular-nums text-slate-900 dark:text-slate-100">
                                {{ number_format($bundle->bundle_price, 2) }}
                            </td>
                            <td class="px-5 py-3">
                                @if($bundle->is_active)
                                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/20 dark:bg-emerald-900/30 dark:text-emerald-300 dark:ring-emerald-500/30">Active</span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-slate-50 px-2 py-0.5 text-xs font-semibold text-slate-600 ring-1 ring-inset ring-slate-500/20 dark:bg-slate-800 dark:text-slate-400 dark:ring-slate-500/30">Inactive</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right">
                                @if($bundle->is_active)
                                <form method="POST" action="{{ route('bundles.destroy', $bundle) }}"
                                      onsubmit="return confirm('Deactivate bundle {{ addslashes($bundle->name) }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="text-xs font-medium text-rose-600 hover:underline dark:text-rose-400">
                                        Deactivate
                                    </button>
                                </form>
                                @else
                                <form method="POST" action="{{ route('bundles.update', $bundle) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="is_active" value="1">
                                    <button type="submit"
                                        class="text-xs font-medium text-emerald-600 hover:underline dark:text-emerald-400">
                                        Reactivate
                                    </button>
                                </form>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>
</div>
@endsection
