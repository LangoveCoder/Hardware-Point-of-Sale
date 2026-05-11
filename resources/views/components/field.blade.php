@props(['label' => null, 'name' => null, 'type' => 'text', 'icon' => null])

<label class="block">
    @if ($label)
        <span class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300">{{ $label }}</span>
    @endif
    <span class="flex min-h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 transition-colors hover:border-slate-300 focus-within:border-indigo-500 focus-within:ring-2 focus-within:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:hover:border-slate-600 dark:focus-within:border-indigo-400 dark:focus-within:ring-indigo-400/15">
        @if ($icon)
            <span class="h-4 w-4 flex-none text-slate-400 [&>svg]:h-4 [&>svg]:w-4 dark:text-slate-500" x-html="$icon('{{ $icon }}')"></span>
        @endif
        <input
            @if ($name) name="{{ $name }}" @endif
            type="{{ $type }}"
            {{ $attributes->class(['w-full border-0 bg-transparent p-0 text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none dark:text-slate-100 dark:placeholder:text-slate-500']) }}
        >
    </span>
</label>
