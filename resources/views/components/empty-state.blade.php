@props(['icon' => 'queueList', 'title', 'description' => null])

<div {{ $attributes->class(['rounded-xl border border-dashed border-slate-200 bg-slate-50/50 px-6 py-10 text-center dark:border-slate-700 dark:bg-slate-800/30']) }}>
    <div class="mx-auto mb-3 flex h-10 w-10 items-center justify-center rounded-xl bg-white text-slate-400 shadow-sm ring-1 ring-slate-200 [&>svg]:h-5 [&>svg]:w-5 dark:bg-slate-800 dark:text-slate-500 dark:ring-slate-700" x-html="$icon('{{ $icon }}')"></div>
    <p class="text-sm font-medium text-slate-700 dark:text-slate-300">{{ $title }}</p>
    @if ($description)
        <p class="mx-auto mt-1 max-w-xs text-sm text-slate-400 dark:text-slate-500">{{ $description }}</p>
    @endif
</div>
