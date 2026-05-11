<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In | MeasurePOS</title>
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
<body class="flex min-h-screen items-center justify-center bg-slate-100 text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100">

<div class="w-full max-w-sm">

    {{-- Brand mark --}}
    <div class="mb-6 text-center">
        <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-600 text-lg font-bold text-white shadow-lg shadow-indigo-600/25">M</div>
        <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-white">MeasurePOS</h1>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Sign in to your account</p>
    </div>

    <div class="rounded-2xl border border-slate-200/80 bg-white p-7 shadow-sm dark:border-slate-800 dark:bg-slate-900">

        {{-- Validation errors --}}
        @if ($errors->any())
            <div class="mb-5 rounded-xl border border-rose-200/70 bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:border-rose-700/40 dark:bg-rose-900/20 dark:text-rose-300">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('auth.login.submit') }}" novalidate class="space-y-4">
            @csrf

            {{-- Email --}}
            <div>
                <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300">
                    Email address
                </label>
                <input
                    id="email" type="email" name="email"
                    value="{{ old('email') }}"
                    required autocomplete="email" autofocus
                    class="block w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 placeholder-slate-400 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:placeholder-slate-500 dark:hover:border-slate-600 dark:focus:border-indigo-400 @error('email') border-rose-400 bg-rose-50/50 @enderror"
                    placeholder="you@example.com"
                >
            </div>

            {{-- Password --}}
            <div>
                <label for="password" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300">
                    Password
                </label>
                <input
                    id="password" type="password" name="password"
                    required autocomplete="current-password"
                    class="block w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 placeholder-slate-400 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:placeholder-slate-500 dark:hover:border-slate-600 dark:focus:border-indigo-400 @error('password') border-rose-400 bg-rose-50/50 @enderror"
                    placeholder="••••••••"
                >
            </div>

            {{-- Remember --}}
            <div class="flex items-center gap-2">
                <input id="remember" type="checkbox" name="remember"
                       class="h-4 w-4 rounded border-slate-300 text-indigo-600 transition focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-700">
                <label for="remember" class="text-sm text-slate-600 dark:text-slate-400">Keep me signed in</label>
            </div>

            {{-- Submit --}}
            <button type="submit"
                class="mt-2 w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-all hover:bg-indigo-700 active:bg-indigo-800 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 focus:ring-offset-1 dark:bg-indigo-500 dark:hover:bg-indigo-600 dark:focus:ring-offset-slate-900">
                Sign in
            </button>
        </form>

    </div>

    <p class="mt-4 text-center text-xs text-slate-400">
        MeasurePOS · Hardware POS &amp; Inventory
    </p>
</div>

</body>
</html>
