@extends('layouts.app', ['title' => 'Audit Trail'])

@section('content')
<div class="space-y-6">
    <x-page-header title="Audit Trail" description="View system activity and security events." />

    {{-- Filters --}}
    <form method="GET" action="{{ route('audit.index') }}" class="flex flex-wrap gap-3">
        <select name="action"
                class="h-9 rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            <option value="">All actions</option>
            @foreach($actions as $action)
                <option value="{{ $action }}" @selected(request('action') === $action)>{{ $action }}</option>
            @endforeach
        </select>
        <select name="entity_type"
                class="h-9 rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            <option value="">All entity types</option>
            @foreach($entityTypes as $type)
                <option value="{{ $type }}" @selected(request('entity_type') === $type)>{{ $type }}</option>
            @endforeach
        </select>
        <input type="date" name="date_from" value="{{ request('date_from') }}"
               class="h-9 rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-700 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
        <input type="date" name="date_to" value="{{ request('date_to') }}"
               class="h-9 rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-700 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
        <button type="submit"
                class="inline-flex h-9 items-center gap-2 rounded-lg bg-indigo-600 px-4 text-sm font-medium text-white hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-600">
            Filter
        </button>
        @if(request()->hasAny(['action', 'entity_type', 'date_from', 'date_to']))
        <a href="{{ route('audit.index') }}"
           class="inline-flex h-9 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm text-slate-600 transition-colors hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
            Clear
        </a>
        @endif
    </form>

    <x-card padding="none">
        @if($logs->isEmpty())
            <div class="p-6">
                <x-empty-state icon="queueList" title="No audit logs found" description="Try adjusting your filters." />
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-100 text-left dark:border-slate-800">
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Timestamp</th>
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Actor</th>
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Action</th>
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Entity</th>
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">IP Address</th>
                            <th class="px-5 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($logs as $log)
                        <tr class="transition-colors hover:bg-slate-50/70 dark:hover:bg-slate-800/50">
                            <td class="px-5 py-3 text-slate-600 dark:text-slate-400">
                                {{ $log->created_at->format('d M Y, H:i') }}
                            </td>
                            <td class="px-5 py-3 font-medium text-slate-900 dark:text-slate-100">
                                {{ $log->actor?->name ?? 'System' }}
                            </td>
                            <td class="px-5 py-3">
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset
                                    @if(str_contains($log->action, 'denied')) bg-rose-50 text-rose-700 ring-rose-600/20 dark:bg-rose-900/30 dark:text-rose-300 dark:ring-rose-500/30
                                    @elseif(str_contains($log->action, 'override')) bg-amber-50 text-amber-700 ring-amber-600/20 dark:bg-amber-900/30 dark:text-amber-300 dark:ring-amber-500/30
                                    @else bg-indigo-50 text-indigo-700 ring-indigo-600/20 dark:bg-indigo-900/30 dark:text-indigo-300 dark:ring-indigo-500/30
                                    @endif">
                                    {{ $log->action }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-slate-600 dark:text-slate-400">
                                {{ $log->entity_type }} #{{ $log->entity_id }}
                            </td>
                            <td class="px-5 py-3 text-slate-600 dark:text-slate-400">
                                {{ $log->ip_address }}
                            </td>
                            <td class="px-5 py-3 text-right">
                                <a href="{{ route('audit.show', $log) }}" class="text-xs font-medium text-indigo-600 hover:underline dark:text-indigo-400">View</a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8">
                                <x-empty-state icon="queueList" title="No audit logs found" description="No events match your current filters." />
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($logs->hasPages())
            <div class="border-t border-slate-100 px-5 py-3 dark:border-slate-800">
                {{ $logs->links() }}
            </div>
            @endif
        @endif
    </x-card>
</div>
@endsection
