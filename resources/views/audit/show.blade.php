@extends('layouts.app', ['title' => 'Audit Log Details'])

@section('content')
<div class="space-y-6">
    <x-page-header title="Audit Log Details" description="ID: {{ $auditLog->id }}">
        <x-slot:actions>
            <x-button variant="secondary" href="{{ route('audit.index') }}">← Back to Audit Trail</x-button>
        </x-slot:actions>
    </x-page-header>

    <x-card>
        <dl class="grid grid-cols-1 gap-x-6 gap-y-5 sm:grid-cols-2">
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Timestamp</dt>
                <dd class="mt-1 text-sm text-slate-900 dark:text-slate-100">{{ $auditLog->created_at->format('l, F j, Y \a\t g:i:s A') }}</dd>
            </div>

            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Actor</dt>
                <dd class="mt-1 text-sm text-slate-900 dark:text-slate-100">
                    @if($auditLog->actor)
                        {{ $auditLog->actor->name }} (ID: {{ $auditLog->actor->id }})
                    @else
                        System
                    @endif
                </dd>
            </div>

            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Action</dt>
                <dd class="mt-1">
                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium
                        @if(str_contains($auditLog->action, 'denied')) bg-rose-100 text-rose-700 dark:bg-rose-900/50 dark:text-rose-300
                        @elseif(str_contains($auditLog->action, 'override')) bg-amber-100 text-amber-700 dark:bg-amber-900/50 dark:text-amber-300
                        @else bg-indigo-100 text-indigo-700 dark:bg-indigo-900/50 dark:text-indigo-300
                        @endif">
                        {{ $auditLog->action }}
                    </span>
                </dd>
            </div>

            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Entity</dt>
                <dd class="mt-1 text-sm text-slate-900 dark:text-slate-100">
                    {{ $auditLog->entity_type }}@if($auditLog->entity_id) #{{ $auditLog->entity_id }}@endif
                </dd>
            </div>

            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">IP Address</dt>
                <dd class="mt-1 text-sm text-slate-900 dark:text-slate-100">{{ $auditLog->ip_address ?: 'N/A' }}</dd>
            </div>

            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">User Agent</dt>
                <dd class="mt-1 break-all text-sm text-slate-900 dark:text-slate-100">{{ $auditLog->user_agent ?: 'N/A' }}</dd>
            </div>
        </dl>

        @if($auditLog->meta)
            <div class="mt-6 border-t border-slate-200 pt-6 dark:border-slate-700">
                <h3 class="mb-3 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Additional Details</h3>
                <div class="rounded-lg bg-slate-50 p-4 dark:bg-slate-900/50">
                    <pre class="whitespace-pre-wrap text-sm text-slate-800 dark:text-slate-200">{{ json_encode($auditLog->meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                </div>
            </div>
        @endif
    </x-card>
</div>
@endsection
