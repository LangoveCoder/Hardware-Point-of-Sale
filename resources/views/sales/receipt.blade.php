<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt {{ $sale->reference }} | MeasurePOS</title>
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
    @vite(['resources/css/app.css'])
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: white !important; }
            .receipt-card { box-shadow: none !important; border: none !important; }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100" style="font-family: 'Manrope', sans-serif;">

<div class="no-print flex items-center justify-between border-b border-slate-200 bg-white px-6 py-3 dark:border-slate-800 dark:bg-slate-900">
    <a href="{{ route('sales.index') }}"
       class="text-sm font-medium text-indigo-600 hover:text-indigo-700 dark:text-indigo-400 dark:hover:text-indigo-300">
        ← Back to Sales
    </a>
    <div class="flex items-center gap-2">
        <span class="text-sm text-slate-500 dark:text-slate-400">{{ $sale->reference }}</span>
        <button onclick="window.print()"
                class="rounded-lg bg-indigo-600 px-4 py-1.5 text-sm font-semibold text-white hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-600">
            Print
        </button>
    </div>
</div>

<div class="flex min-h-screen items-start justify-center py-8 print:py-0">
    <div class="receipt-card w-full max-w-sm rounded-2xl bg-white shadow-xl dark:bg-slate-900 print:max-w-none print:rounded-none print:shadow-none">

        {{-- Void watermark --}}
        @if($sale->status === 'void')
        <div class="relative">
            <div class="pointer-events-none absolute inset-0 flex items-center justify-center opacity-10">
                <span class="rotate-[-30deg] text-7xl font-black tracking-widest text-rose-600">VOID</span>
            </div>
        @endif

        <div class="p-6">

            {{-- Store header --}}
            <div class="mb-5 text-center">
                <p class="text-lg font-bold text-slate-900 dark:text-white">MeasurePOS</p>
                <p class="text-xs text-slate-500 dark:text-slate-400">Hardware Store</p>

                @if($sale->status === 'void')
                <div class="mt-3 rounded-xl border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 dark:border-rose-800 dark:bg-rose-900/20 dark:text-rose-400">
                    VOID — {{ $sale->meta['void_reason'] ?? 'No reason given' }}
                </div>
                @endif
            </div>

            {{-- Meta row --}}
            <div class="mb-4 space-y-0.5 border-y border-dashed border-slate-200 py-3 dark:border-slate-700">
                <div class="flex justify-between text-xs">
                    <span class="text-slate-500 dark:text-slate-400">Invoice</span>
                    <span class="font-mono font-semibold text-slate-900 dark:text-slate-100">{{ $sale->reference }}</span>
                </div>
                <div class="flex justify-between text-xs">
                    <span class="text-slate-500 dark:text-slate-400">Date</span>
                    <span class="text-slate-700 dark:text-slate-300">
                        {{ $sale->sold_at?->setTimezone('Asia/Karachi')->format('d M Y, h:i A') }}
                    </span>
                </div>
                @if($sale->cashier)
                <div class="flex justify-between text-xs">
                    <span class="text-slate-500 dark:text-slate-400">Cashier</span>
                    <span class="text-slate-700 dark:text-slate-300">{{ $sale->cashier->name }}</span>
                </div>
                @endif
                @if($sale->customer_name)
                <div class="flex justify-between text-xs">
                    <span class="text-slate-500 dark:text-slate-400">Customer</span>
                    <span class="text-slate-700 dark:text-slate-300">{{ $sale->customer_name }}</span>
                </div>
                @endif
            </div>

            {{-- Line items --}}
            <div class="mb-4 divide-y divide-slate-100 dark:divide-slate-800">
                @foreach($sale->items->filter(fn($i) => $i->line_type !== 'component') as $item)
                <div class="py-2">
                    <div class="flex items-start justify-between gap-2 text-sm">
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-medium text-slate-900 dark:text-slate-100">{{ $item->description }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                {{ rtrim(rtrim(number_format($item->quantity, 4), '0'), '.') }}
                                {{ $item->unit }}
                                × PKR {{ number_format($item->unit_price, 2) }}
                                @if($item->original_unit_price && $item->unit_price != $item->original_unit_price)
                                    <span class="text-amber-600 dark:text-amber-400">
                                        (was PKR {{ number_format($item->original_unit_price, 2) }})
                                    </span>
                                @endif
                            </p>
                        </div>
                        <span class="shrink-0 font-mono text-sm font-semibold tabular-nums text-slate-900 dark:text-slate-100">
                            PKR {{ number_format($item->line_total, 2) }}
                        </span>
                    </div>
                </div>
                @endforeach
            </div>

            {{-- Totals --}}
            <div class="space-y-1 border-t border-slate-200 pt-3 text-sm dark:border-slate-700">
                <div class="flex justify-between text-slate-600 dark:text-slate-400">
                    <span>Subtotal</span>
                    <span class="font-mono tabular-nums">PKR {{ number_format($sale->subtotal, 2) }}</span>
                </div>
                @if($sale->discount_total > 0)
                <div class="flex justify-between text-rose-600 dark:text-rose-400">
                    <span>Discount</span>
                    <span class="font-mono tabular-nums">- PKR {{ number_format($sale->discount_total, 2) }}</span>
                </div>
                @endif
                @if($sale->tax_total > 0)
                <div class="flex justify-between text-slate-600 dark:text-slate-400">
                    <span>Tax</span>
                    <span class="font-mono tabular-nums">PKR {{ number_format($sale->tax_total, 2) }}</span>
                </div>
                @endif
                <div class="flex justify-between border-t border-slate-200 pt-2 text-base font-bold dark:border-slate-700">
                    <span class="text-slate-900 dark:text-white">Total</span>
                    <span class="font-mono tabular-nums text-slate-900 dark:text-white">PKR {{ number_format($sale->total, 2) }}</span>
                </div>
                <div class="flex justify-between text-slate-600 dark:text-slate-400">
                    <span>Cash received</span>
                    <span class="font-mono tabular-nums">PKR {{ number_format($sale->amount_paid, 2) }}</span>
                </div>
                @if($sale->change_due > 0)
                <div class="flex justify-between font-semibold text-emerald-700 dark:text-emerald-400">
                    <span>Change</span>
                    <span class="font-mono tabular-nums">PKR {{ number_format($sale->change_due, 2) }}</span>
                </div>
                @endif
            </div>

            <p class="mt-5 text-center text-xs text-slate-400 dark:text-slate-600">Thank you for your business!</p>
        </div>

        @if($sale->status === 'void')
        </div>
        @endif

    </div>
</div>

</body>
</html>
