@props(['title' => null, 'description' => null, 'padding' => 'default'])

@php
    $paddingClasses = [
        'none'    => '',
        'sm'      => 'p-4',
        'default' => 'p-5',
    ];
@endphp

<section {{ $attributes->class(['rounded-xl border border-slate-200/80 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900', $paddingClasses[$padding] ?? $paddingClasses['default']]) }}>
    @if ($title || $description)
        <div class="mb-4">
            @if ($title)
                <h3 class="text-xs font-semibold uppercase tracking-widest text-slate-400 dark:text-slate-500">{{ $title }}</h3>
            @endif
            @if ($description)
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ $description }}</p>
            @endif
        </div>
    @endif
    {{ $slot }}
</section>
