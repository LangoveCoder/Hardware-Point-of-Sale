@extends('layouts.app', ['title' => 'Users'])

@section('content')
<div class="space-y-5">
    <x-page-header title="Users" description="Admin view of active system accounts and assigned roles." />

    <x-card padding="none">
        <div class="border-b border-slate-100 px-5 py-3.5 dark:border-slate-800">
            <h3 class="text-xs font-semibold uppercase tracking-widest text-slate-400 dark:text-slate-500">User Accounts</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-slate-100 text-left dark:border-slate-800">
                        <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Name</th>
                        <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Email</th>
                        <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Phone</th>
                        <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Role</th>
                        <th class="px-5 py-3 text-center text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($users as $user)
                        <tr class="transition-colors hover:bg-slate-50/70 dark:hover:bg-slate-800/50">
                            <td class="px-5 py-3 font-medium text-slate-900 dark:text-slate-100">{{ $user->name }}</td>
                            <td class="px-5 py-3 text-slate-600 dark:text-slate-400">{{ $user->email }}</td>
                            <td class="px-5 py-3 text-slate-600 dark:text-slate-400">{{ $user->phone ?? '—' }}</td>
                            <td class="px-5 py-3 text-slate-600 dark:text-slate-400">
                                {{ $user->roles->pluck('name')->join(', ') ?: 'Unassigned' }}
                            </td>
                            <td class="px-5 py-3 text-center">
                                @if($user->is_active)
                                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/20 dark:bg-emerald-900/30 dark:text-emerald-300 dark:ring-emerald-500/30">Active</span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-slate-50 px-2 py-0.5 text-xs font-semibold text-slate-600 ring-1 ring-inset ring-slate-500/20 dark:bg-slate-800 dark:text-slate-400 dark:ring-slate-500/30">Inactive</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8">
                                <x-empty-state icon="users" title="No users found" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="border-t border-slate-100 px-5 py-3 dark:border-slate-800">
            {{ $users->links() }}
        </div>
    </x-card>
</div>
@endsection
