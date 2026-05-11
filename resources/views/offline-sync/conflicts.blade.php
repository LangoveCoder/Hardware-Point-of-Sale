@extends('layouts.app', ['title' => 'Sync Conflicts'])

@section('content')
<div class="space-y-6">
    <x-page-header title="Sync Conflicts" description="Offline sales that could not be automatically reconciled.">
        <x-slot:actions>
            <x-button variant="secondary" href="{{ route('sales.index') }}">← Sales</x-button>
        </x-slot:actions>
    </x-page-header>

    @if(session('success'))
        <x-alert type="success">{{ session('success') }}</x-alert>
    @endif
    @if(session('error'))
        <x-alert type="error">{{ session('error') }}</x-alert>
    @endif

    <x-card padding="none">
        @if($jobs->isEmpty())
            <div class="p-6">
                <x-empty-state icon="checkCircle" title="No conflicts" description="All offline sales have been reconciled." />
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-100 text-left dark:border-slate-800">
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Reference</th>
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Client</th>
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Conflict</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Total</th>
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Queued</th>
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($jobs as $job)
                        <tr class="transition-colors hover:bg-slate-50/70 dark:hover:bg-slate-800/50">
                            <td class="px-5 py-3 font-mono text-xs text-slate-600 dark:text-slate-400">{{ $job->client_reference }}</td>
                            <td class="px-5 py-3 text-slate-600 dark:text-slate-400">{{ $job->client_id }}</td>
                            <td class="px-5 py-3">
                                <span class="inline-flex items-center rounded-full bg-rose-50 px-2 py-0.5 text-xs font-semibold text-rose-700 ring-1 ring-inset ring-rose-600/20 dark:bg-rose-900/30 dark:text-rose-300 dark:ring-rose-500/30">
                                    {{ $job->conflict_data['type'] ?? 'unknown' }}
                                </span>
                                @if(isset($job->conflict_data['message']))
                                    <p class="mt-1 max-w-xs text-xs text-slate-500 dark:text-slate-400">{{ $job->conflict_data['message'] }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right font-mono font-medium tabular-nums text-slate-900 dark:text-slate-100">
                                {{ number_format($job->payload['total'] ?? 0, 2) }}
                            </td>
                            <td class="px-5 py-3 text-xs text-slate-500 dark:text-slate-400">
                                {{ $job->created_at->diffForHumans() }}
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-2">
                                    {{-- Accept: partially fill with available stock --}}
                                    <form method="POST" action="{{ route('offline-sync.conflicts.resolve', $job) }}"
                                          onsubmit="return confirm('Accept this sale with available stock?')">
                                        @csrf
                                        <input type="hidden" name="action" value="accept">
                                        <button type="submit"
                                                class="rounded-md bg-indigo-600 px-3 py-1 text-xs font-medium text-white transition-colors hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-600">
                                            Accept
                                        </button>
                                    </form>

                                    {{-- Void: reject without creating --}}
                                    <form method="POST" action="{{ route('offline-sync.conflicts.resolve', $job) }}"
                                          onsubmit="return confirm('Void this offline sale? It will not be recorded.')">
                                        @csrf
                                        <input type="hidden" name="action" value="void">
                                        <button type="submit"
                                                class="rounded-md border border-slate-200 bg-white px-3 py-1 text-xs font-medium text-slate-700 transition-colors hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                                            Void
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-5 py-3 dark:border-slate-800">
                {{ $jobs->links() }}
            </div>
        @endif
    </x-card>
</div>
@endsection
