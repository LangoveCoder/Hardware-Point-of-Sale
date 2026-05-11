<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales Report — {{ $from->toDateString() }} to {{ $to->toDateString() }}</title>
    @vite(['resources/css/app.css'])
    <style>
        @media print {
            body { font-size: 11px; }
            .no-print { display: none !important; }
            table { page-break-inside: auto; }
            tr { page-break-inside: avoid; }
        }
    </style>
</head>
<body class="bg-white p-8 text-slate-900">

    <div class="no-print mb-4 flex gap-2">
        <button onclick="window.print()"
                class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
            Print
        </button>
        <button onclick="window.close()"
                class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
            Close
        </button>
    </div>

    <div class="mb-6 text-center">
        <h1 class="text-xl font-bold">MeasurePOS — Sales Report</h1>
        <p class="text-sm text-slate-500">
            {{ $from->format('d M Y') }} to {{ $to->format('d M Y') }}
        </p>
        <p class="text-xs text-slate-400">Generated: {{ now()->format('d M Y H:i') }}</p>
    </div>

    {{-- Summary --}}
    <div class="mb-6 grid grid-cols-4 gap-4 rounded-lg border border-slate-200 p-4">
        <div class="text-center">
            <p class="text-xs text-slate-500">Revenue</p>
            <p class="text-lg font-bold">PKR {{ number_format($summary->total_revenue, 2) }}</p>
        </div>
        <div class="text-center">
            <p class="text-xs text-slate-500">Transactions</p>
            <p class="text-lg font-bold">{{ $summary->transaction_count }}</p>
        </div>
        <div class="text-center">
            <p class="text-xs text-slate-500">Avg Basket</p>
            <p class="text-lg font-bold">PKR {{ number_format($summary->avg_basket, 2) }}</p>
        </div>
        <div class="text-center">
            <p class="text-xs text-slate-500">Discount</p>
            <p class="text-lg font-bold text-rose-600">PKR {{ number_format($summary->total_discount, 2) }}</p>
        </div>
    </div>

    {{-- Top products --}}
    <h2 class="mb-2 text-sm font-semibold uppercase tracking-wide text-slate-500">Top Products</h2>
    <table class="mb-6 w-full border-collapse text-sm">
        <thead>
            <tr class="border-b-2 border-slate-300">
                <th class="py-2 text-left">Product</th>
                <th class="py-2 text-right">Qty Sold</th>
                <th class="py-2 text-right">Revenue</th>
            </tr>
        </thead>
        <tbody>
            @foreach($topProducts as $p)
            <tr class="border-b border-slate-100">
                <td class="py-1.5">{{ $p->name }} <span class="text-xs text-slate-400">({{ $p->sku }})</span></td>
                <td class="py-1.5 text-right">{{ number_format($p->total_qty, 2) }} {{ $p->base_unit }}</td>
                <td class="py-1.5 text-right font-medium">PKR {{ number_format($p->total_revenue, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    {{-- Daily breakdown --}}
    <h2 class="mb-2 text-sm font-semibold uppercase tracking-wide text-slate-500">Daily Breakdown</h2>
    <table class="w-full border-collapse text-sm">
        <thead>
            <tr class="border-b-2 border-slate-300">
                <th class="py-2 text-left">Date</th>
                <th class="py-2 text-right">Transactions</th>
                <th class="py-2 text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($dailyBreakdown as $day)
            <tr class="border-b border-slate-100">
                <td class="py-1.5">{{ \Carbon\Carbon::parse($day->sale_date)->format('d M Y') }}</td>
                <td class="py-1.5 text-right">{{ $day->transaction_count }}</td>
                <td class="py-1.5 text-right font-medium">PKR {{ number_format($day->daily_total, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="border-t-2 border-slate-300 font-bold">
                <td class="py-2">Total</td>
                <td class="py-2 text-right">{{ $summary->transaction_count }}</td>
                <td class="py-2 text-right">PKR {{ number_format($summary->total_revenue, 2) }}</td>
            </tr>
        </tfoot>
    </table>

</body>
</html>
