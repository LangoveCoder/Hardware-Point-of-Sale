@extends('layouts.app', ['title' => 'Audit Trail'])

@section('content')
<div class="space-y-6">
    <x-page-header title="Audit Trail" description="Admin investigation view for sensitive actions." />

    <x-card title="Audit Events" padding="none">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-slate-100 text-left dark:border-slate-800">
                        <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Time</th>
                        <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Action</th>
                        <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Actor</th>
                        <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Entity</th>
                        <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Context</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($logs as $log)
                        <tr class="transition-colors hover:bg-slate-50/70 dark:hover:bg-slate-800/50">
                            <td class="px-5 py-3 text-slate-600 dark:text-slate-400">{{ $log->created_at?->format('d M Y H:i') }}</td>
                            <td class="px-5 py-3 font-medium text-slate-900 dark:text-slate-100">{{ $log->action }}</td>
                            <td class="px-5 py-3 text-slate-700 dark:text-slate-300">{{ $log->actor?->name ?? 'System' }}</td>
                            <td class="px-5 py-3 text-slate-600 dark:text-slate-400">{{ class_basename($log->entity_type) }} #{{ $log->entity_id ?? '-' }}</td>
                            <td class="px-5 py-3 text-xs text-slate-500 dark:text-slate-400">{{ json_encode($log->meta) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8">
                                <x-empty-state icon="exclamationTriangle" title="No audit events found" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="border-t border-slate-100 px-5 py-3 dark:border-slate-800">
            {{ $logs->withQueryString()->links() }}
        </div>
    </x-card>
</div>
@endsection
