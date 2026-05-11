@props(['type' => 'info', 'dismissible' => false])

@php
    $styles = [
        'info'    => ['border-sky-200/70 bg-sky-50 text-sky-800 dark:border-sky-700/40 dark:bg-sky-900/20 dark:text-sky-300', 'exclamationTriangle'],
        'warning' => ['border-amber-200/70 bg-amber-50 text-amber-800 dark:border-amber-700/40 dark:bg-amber-900/20 dark:text-amber-300', 'exclamationTriangle'],
        'success' => ['border-emerald-200/70 bg-emerald-50 text-emerald-800 dark:border-emerald-700/40 dark:bg-emerald-900/20 dark:text-emerald-300', 'checkCircle'],
        'error'   => ['border-rose-200/70 bg-rose-50 text-rose-800 dark:border-rose-700/40 dark:bg-rose-900/20 dark:text-rose-300', 'xCircle'],
    ];

    [$classes, $icon] = $styles[$type] ?? $styles['info'];
@endphp

<div
    @if ($dismissible) x-data="{ visible: true }" x-show="visible" x-transition @endif
    {{ $attributes->class(['rounded-xl border px-4 py-3 text-sm', $classes]) }}
>
    <div class="flex gap-3">
        <span class="mt-0.5 h-4 w-4 flex-none [&>svg]:h-4 [&>svg]:w-4" x-html="$icon('{{ $icon }}')"></span>
        <div class="min-w-0 flex-1">{{ $slot }}</div>
        @if ($dismissible)
            <button type="button" class="text-xs font-medium opacity-60 hover:opacity-100 transition-opacity" x-on:click="visible = false">Dismiss</button>
        @endif
    </div>
</div>
