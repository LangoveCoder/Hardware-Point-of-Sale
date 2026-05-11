@props(['title', 'description' => null])

<div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
    <div>
        <h1 class="text-lg font-semibold leading-none text-slate-900 dark:text-white">{{ $title }}</h1>
        @if ($description)
            <p class="mt-1.5 text-sm text-slate-500 dark:text-slate-400">{{ $description }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="flex flex-wrap items-center gap-2">
            {{ $actions }}
        </div>
    @endisset
</div>
