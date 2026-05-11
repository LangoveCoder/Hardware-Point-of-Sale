<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @auth<meta name="user-role" content="{{ auth()->user()->primaryRole() ?? 'cashier' }}">@endauth
    <title>{{ isset($title) ? $title.' | MeasurePOS' : 'MeasurePOS' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <script>
        (function () {
            var t = localStorage.getItem('theme');
            if (t === 'dark' || (!t && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100" x-data>
<div class="flex min-h-screen flex-col">

    {{-- ── Header ─────────────────────────────────────────────────────────── --}}
    <header class="sticky top-0 z-30 border-b border-slate-200/80 bg-white/90 backdrop-blur-md dark:border-slate-800 dark:bg-slate-900/90">
        <div class="mx-auto flex h-14 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">

            {{-- Brand --}}
            <div class="flex items-center gap-2.5">
                <div class="flex h-8 w-8 flex-none items-center justify-center rounded-lg bg-indigo-600 text-xs font-bold tracking-tight text-white shadow-sm">
                    M
                </div>
                <div class="hidden sm:block">
                    <p class="text-sm font-semibold leading-none text-slate-900 dark:text-white">MeasurePOS</p>
                    <p class="mt-0.5 text-[10px] font-medium uppercase tracking-widest text-slate-400">Hardware</p>
                </div>
            </div>

            {{-- Right controls --}}
            <div class="flex items-center gap-1" x-data="onlineStatus">

                {{-- Connectivity badge --}}
                <span class="hidden items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium sm:inline-flex"
                      :class="isOnline ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400' : 'bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400'">
                    <span class="h-1.5 w-1.5 rounded-full"
                          :class="isOnline ? 'bg-emerald-500' : 'bg-amber-500 animate-pulse'"></span>
                    <span x-text="isOnline ? 'Online' : 'Offline'"></span>
                </span>

                {{-- Pending sync button --}}
                <button @click="triggerSync"
                        :disabled="!isOnline || pendingCount === 0 || syncing"
                        x-show="pendingCount > 0 || syncing"
                        class="hidden items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-700 transition hover:bg-amber-100 disabled:opacity-50 dark:bg-amber-900/30 dark:text-amber-400 dark:hover:bg-amber-900/50 sm:inline-flex">
                    <span class="h-3.5 w-3.5 [&>svg]:h-3.5 [&>svg]:w-3.5" x-html="$icon('signalSlash')"></span>
                    <span x-text="syncing ? 'Syncing…' : pendingCount + ' pending'"></span>
                </button>

                {{-- Theme toggle --}}
                <div x-data="themeToggle">
                    <button @click="toggle"
                            class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-800 dark:hover:text-slate-300"
                            :title="isDark ? 'Light mode' : 'Dark mode'">
                        <span class="block h-4 w-4 [&>svg]:h-4 [&>svg]:w-4" x-show="isDark" x-html="$icon('sun')"></span>
                        <span class="block h-4 w-4 [&>svg]:h-4 [&>svg]:w-4" x-show="!isDark" x-html="$icon('moon')"></span>
                    </button>
                </div>

                {{-- Divider --}}
                @auth
                <div class="mx-1 h-5 w-px bg-slate-200 dark:bg-slate-700"></div>

                {{-- User --}}
                <div class="hidden items-center gap-2 sm:flex">
                    <div class="flex h-7 w-7 items-center justify-center rounded-full bg-indigo-100 text-xs font-semibold text-indigo-700 dark:bg-indigo-900/50 dark:text-indigo-300">
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                    </div>
                    <span class="text-sm font-medium text-slate-600 dark:text-slate-400">{{ auth()->user()->name }}</span>
                </div>
                <form method="POST" action="{{ route('auth.logout') }}">
                    @csrf
                    <button type="submit"
                        class="rounded-lg px-3 py-1.5 text-xs font-medium text-slate-500 transition hover:bg-slate-100 hover:text-slate-700 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-200">
                        Sign out
                    </button>
                </form>
                @endauth
            </div>
        </div>
    </header>

    {{-- ── Page body ────────────────────────────────────────────────────────── --}}
    <div class="mx-auto w-full max-w-7xl flex-1 px-4 py-5 sm:px-6 lg:px-8">
        <div class="grid grid-cols-12 gap-5">

            {{-- ── Sidebar (always dark) ─────────────────────────────────── --}}
            <aside class="dark col-span-12 rounded-xl bg-slate-900 shadow-lg shadow-slate-900/10 lg:col-span-3">
                <div class="flex h-full flex-col p-3">

                    {{-- Main nav --}}
                    <nav class="space-y-0.5">
                        <x-nav-link :href="route('dashboard')" icon="home" :active="request()->routeIs('dashboard')">Dashboard</x-nav-link>
                        <x-nav-link :href="route('pos.index')" icon="shoppingCart" :active="request()->routeIs('pos.*')">Point of Sale</x-nav-link>
                        <x-nav-link :href="route('sales.index')" icon="clipboardDocumentList" :active="request()->routeIs('sales.index')">Sales History</x-nav-link>
                    </nav>

                    @if(auth()->user()?->hasAnyRole(['admin', 'manager']))
                    <div class="my-3 border-t border-slate-800"></div>
                    <p class="mb-1.5 px-3 text-[10px] font-semibold uppercase tracking-widest text-slate-500">Operations</p>
                    <nav class="space-y-0.5">
                        <x-nav-link :href="route('products.index')" icon="cube" :active="request()->routeIs('products.*')">Products</x-nav-link>
                        <x-nav-link :href="route('bundles.index')" icon="squares2x2" :active="request()->routeIs('bundles.*')">Bundles</x-nav-link>
                        <x-nav-link :href="route('inventory.index')" icon="archiveBox" :active="request()->routeIs('inventory.*')">Inventory</x-nav-link>
                        <x-nav-link :href="route('purchases.index')" icon="truck" :active="request()->routeIs('purchases.*')">Purchases</x-nav-link>
                        <x-nav-link :href="route('reports.index')" icon="chartBar" :active="request()->routeIs('reports.*')">Reports</x-nav-link>
                        <x-nav-link :href="route('customers.index')" icon="users" :active="request()->routeIs('customers.*')">Customers</x-nav-link>
                    </nav>
                    @endif

                    @if(auth()->user()?->hasRole('admin'))
                    <div class="my-3 border-t border-slate-800"></div>
                    <p class="mb-1.5 px-3 text-[10px] font-semibold uppercase tracking-widest text-slate-500">System</p>
                    <nav class="space-y-0.5">
                        <x-nav-link :href="route('users.index')" icon="users" :active="request()->routeIs('users.*')">Users</x-nav-link>
                        <x-nav-link :href="route('expenses.index')" icon="receiptPercent" :active="request()->routeIs('expenses.*')">Expenses</x-nav-link>
                        <x-nav-link :href="route('offline-sync.conflicts')" icon="signalSlash" :active="request()->routeIs('offline-sync.*')">Sync Conflicts</x-nav-link>
                    </nav>
                    @endif

                </div>
            </aside>

            {{-- ── Main content ──────────────────────────────────────────── --}}
            <main class="col-span-12 min-w-0 lg:col-span-9">
                <x-notifications />
                @yield('content')
            </main>

        </div>
    </div>
</div>
@stack('scripts')
</body>
</html>
