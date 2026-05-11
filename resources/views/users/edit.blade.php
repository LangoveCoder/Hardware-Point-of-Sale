@extends('layouts.app', ['title' => 'Edit User'])

@section('content')
<div class="space-y-6">
    <x-page-header title="Edit User" description="Update account details, role, and active status.">
        <x-slot:actions>
            <x-button variant="secondary" href="{{ route('users.index') }}">Back</x-button>
        </x-slot:actions>
    </x-page-header>

    <x-card title="{{ $user->name }}">
        <form method="POST" action="{{ route('users.update', $user) }}" class="grid gap-4 md:grid-cols-2">
            @csrf
            @method('PUT')
            <x-field label="Name" name="name" :value="$user->name" required />
            <x-field label="Email" name="email" type="email" :value="$user->email" required />
            <x-field label="Phone" name="phone" :value="$user->phone" />
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-300">Role</label>
                <select name="role" required class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                    @foreach($roles as $role)
                        <option value="{{ $role->slug }}" @selected($user->roles->contains('slug', $role->slug))>{{ $role->name }}</option>
                    @endforeach
                </select>
            </div>
            <x-field label="New Password" name="password" type="password" />
            <x-field label="Confirm New Password" name="password_confirmation" type="password" />
            <label class="flex items-center gap-2 text-sm text-slate-700 dark:text-slate-300">
                <input type="checkbox" name="is_active" value="1" @checked($user->is_active) class="rounded border-slate-300 dark:border-slate-600">
                Active
            </label>
            <div class="md:col-span-2">
                <x-button type="submit">Save Changes</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection
