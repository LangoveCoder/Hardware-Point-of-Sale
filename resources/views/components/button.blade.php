@props(['href' => null, 'variant' => 'primary', 'icon' => null])

@php
    $styles = [
        'primary'   => 'bg-indigo-600 text-white shadow-sm hover:bg-indigo-700 active:bg-indigo-800 dark:bg-indigo-500 dark:hover:bg-indigo-600',
        'secondary' => 'bg-white text-slate-700 shadow-sm ring-1 ring-inset ring-slate-200 hover:bg-slate-50 hover:ring-slate-300 dark:bg-slate-800 dark:text-slate-200 dark:ring-slate-700 dark:hover:bg-slate-700',
        'success'   => 'bg-emerald-600 text-white shadow-sm hover:bg-emerald-700 active:bg-emerald-800 dark:bg-emerald-500 dark:hover:bg-emerald-600',
        'danger'    => 'bg-rose-600 text-white shadow-sm hover:bg-rose-700 active:bg-rose-800 dark:bg-rose-500 dark:hover:bg-rose-600',
    ];

    $classes = 'inline-flex min-h-9 items-center justify-center gap-2 rounded-lg px-3.5 py-2 text-sm font-medium transition-all focus:outline-none focus:ring-2 focus:ring-indigo-500/40 focus:ring-offset-1 dark:focus:ring-offset-slate-900 disabled:cursor-not-allowed disabled:opacity-50';
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class([$classes, $styles[$variant] ?? $styles['primary']]) }}>
        @if ($icon)
            <span class="h-4 w-4 flex-none [&>svg]:h-4 [&>svg]:w-4" x-html="$icon('{{ $icon }}')"></span>
        @endif
        {{ $slot }}
    </a>
@else
    <button {{ $attributes->class([$classes, $styles[$variant] ?? $styles['primary']]) }}>
        @if ($icon)
            <span class="h-4 w-4 flex-none [&>svg]:h-4 [&>svg]:w-4" x-html="$icon('{{ $icon }}')"></span>
        @endif
        {{ $slot }}
    </button>
@endif
