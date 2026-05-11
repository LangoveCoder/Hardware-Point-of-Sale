@extends('layouts.app', ['title' => 'New Customer'])

@section('content')
<div class="space-y-6">
    <x-page-header title="New Customer" description="Add a loyal customer with a credit account.">
        <x-slot:actions>
            <x-button variant="secondary" href="{{ route('customers.index') }}">← Customers</x-button>
        </x-slot:actions>
    </x-page-header>

    <x-card>
        <form method="POST" action="{{ route('customers.store') }}" class="space-y-5">
            @csrf

            <x-field label="Full Name" name="name" required>
                <input type="text" id="name" name="name" value="{{ old('name') }}" required autofocus
                       class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </x-field>

            <x-field label="Phone" name="phone">
                <input type="text" id="phone" name="phone" value="{{ old('phone') }}"
                       class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </x-field>

            <x-field label="Address" name="address">
                <input type="text" id="address" name="address" value="{{ old('address') }}"
                       class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
            </x-field>

            <x-field label="Notes" name="notes">
                <textarea id="notes" name="notes" rows="3"
                          class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">{{ old('notes') }}</textarea>
            </x-field>

            <div class="flex gap-3 pt-1">
                <x-button variant="primary" type="submit">Create Customer</x-button>
                <x-button variant="secondary" href="{{ route('customers.index') }}">Cancel</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection
