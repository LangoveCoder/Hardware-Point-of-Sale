@extends('layouts.app', ['title' => 'Create User'])

@section('content')
<div class="space-y-6">
    <x-page-header title="Create User" description="Add a staff account and assign one role.">
        <x-slot:actions>
            <x-button variant="secondary" href="{{ route('users.index') }}">Back</x-button>
        </x-slot:actions>
    </x-page-header>

    <x-card title="Account Details">
        <form method="POST" action="{{ route('users.store') }}" class="grid gap-4 md:grid-cols-2">
            @csrf
            <x-field label="Name" name="name" required />
            <x-field label="Email" name="email" type="email" required />
            <x-field label="Phone" name="phone" />
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-300">Role</label>
                <select name="role" required class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    @foreach($roles as $role)
                        <option value="{{ $role->slug }}">{{ $role->name }}</option>
                    @endforeach
                </select>
            </div>
            <x-field label="Password" name="password" type="password" required />
            <x-field label="Confirm Password" name="password_confirmation" type="password" required />
            <label class="flex items-center gap-2 text-sm text-slate-700 dark:text-slate-300">
                <input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-300 dark:border-slate-600">
                Active
            </label>
            <div class="md:col-span-2">
                <x-button type="submit">Create User</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection
