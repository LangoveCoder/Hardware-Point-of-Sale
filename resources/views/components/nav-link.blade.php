@props(['href', 'icon' => null, 'active' => false])

<a
    href="{{ $href }}"
    {{ $attributes->class([
        'flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-medium transition-colors',
        'bg-indigo-600 text-white shadow-sm dark:bg-indigo-500 dark:text-white' => $active,
        'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-slate-100' => ! $active,
    ]) }}
>
    @if ($icon)
        <span @class([
            'h-4 w-4 flex-none [&>svg]:h-4 [&>svg]:w-4',
            'opacity-90' => $active,
            'opacity-60' => ! $active,
        ]) x-html="$icon('{{ $icon }}')"></span>
    @endif
    <span class="truncate">{{ $slot }}</span>
</a>
