@extends('layouts.app', ['title' => 'Customers'])

@section('content')
<div class="space-y-6">
    <x-page-header title="Customers" description="Loyal customers with credit accounts.">
        <x-slot:actions>
            <x-button variant="primary" href="{{ route('customers.create') }}">+ New Customer</x-button>
        </x-slot:actions>
    </x-page-header>

    <x-card padding="none">
        {{-- Filter --}}
        <div class="border-b border-slate-100 px-5 py-3 dark:border-slate-800">
            <form method="GET" class="flex gap-2">
                <input type="text" name="q" value="{{ $q }}" placeholder="Search name or phone…"
                       class="h-9 w-64 rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                <x-button variant="secondary" type="submit">Search</x-button>
                @if($q->isNotEmpty())
                    <x-button variant="secondary" href="{{ route('customers.index') }}">Clear</x-button>
                @endif
            </form>
        </div>

        @if($customers->isEmpty())
            <div class="p-6">
                <x-empty-state icon="users" title="No customers" description="Add loyal customers to track their credit accounts." />
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-100 text-left dark:border-slate-800">
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Name</th>
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Phone</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Balance Owed</th>
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Status</th>
                            <th class="px-5 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($customers as $customer)
                        @php $balance = $customer->balance; @endphp
                        <tr class="transition-colors hover:bg-slate-50/70 dark:hover:bg-slate-800/50">
                            <td class="px-5 py-3 font-medium text-slate-900 dark:text-slate-100">{{ $customer->name }}</td>
                            <td class="px-5 py-3 text-slate-600 dark:text-slate-400">{{ $customer->phone ?? '—' }}</td>
                            <td class="px-5 py-3 text-right font-mono tabular-nums">
                                @if($balance > 0)
                                    <span class="font-semibold text-rose-600 dark:text-rose-400">PKR {{ number_format($balance, 2) }}</span>
                                @elseif($balance < 0)
                                    <span class="font-semibold text-emerald-600 dark:text-emerald-400">PKR {{ number_format(abs($balance), 2) }} overpaid</span>
                                @else
                                    <span class="text-slate-400 dark:text-slate-500">Clear</span>
                                @endif
                            </td>
                            <td class="px-5 py-3">
                                @if($customer->is_active)
                                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/20 dark:bg-emerald-900/30 dark:text-emerald-300 dark:ring-emerald-500/30">Active</span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-slate-50 px-2 py-0.5 text-xs font-semibold text-slate-600 ring-1 ring-inset ring-slate-500/20 dark:bg-slate-800 dark:text-slate-400 dark:ring-slate-600/30">Inactive</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right">
                                <a href="{{ route('customers.show', $customer->id) }}"
                                   class="text-xs font-medium text-indigo-600 hover:text-indigo-700 dark:text-indigo-400 dark:hover:text-indigo-300">View →</a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-5 py-3 dark:border-slate-800">
                {{ $customers->links() }}
            </div>
        @endif
    </x-card>
</div>
@endsection
