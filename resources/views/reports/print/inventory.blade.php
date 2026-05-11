<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Report</title>
    @vite(['resources/css/app.css'])
    <style>
        @media print {
            body { font-size: 10px; }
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
        <h1 class="text-xl font-bold">MeasurePOS — Inventory Report</h1>
        <p class="text-xs text-slate-400">Generated: {{ now()->format('d M Y H:i') }}</p>
    </div>

    <div class="mb-4 grid grid-cols-3 gap-4 rounded-lg border border-slate-200 p-4 text-center">
        <div>
            <p class="text-xs text-slate-500">Total Stock Value</p>
            <p class="text-lg font-bold">PKR {{ number_format($totalStockValue, 2) }}</p>
        </div>
        <div>
            <p class="text-xs text-slate-500">Low Stock</p>
            <p class="text-lg font-bold text-amber-600">{{ $lowStockCount }}</p>
        </div>
        <div>
            <p class="text-xs text-slate-500">Out of Stock</p>
            <p class="text-lg font-bold text-rose-600">{{ $outOfStockCount }}</p>
        </div>
    </div>

    <table class="w-full border-collapse text-sm">
        <thead>
            <tr class="border-b-2 border-slate-300">
                <th class="py-2 text-left">Product</th>
                <th class="py-2 text-left">Category</th>
                <th class="py-2 text-right">On Hand</th>
                <th class="py-2 text-right">Reorder</th>
                <th class="py-2 text-right">Cost</th>
                <th class="py-2 text-right">Value</th>
                <th class="py-2 text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($items as $item)
            @php
                $qty = (float) $item->quantity_on_hand;
                $isOut = $qty <= 0;
                $isLow = !$isOut && $qty <= (float) $item->reorder_level;
            @endphp
            <tr class="border-b border-slate-100">
                <td class="py-1.5">{{ $item->product_name }}</td>
                <td class="py-1.5 text-slate-500">{{ $item->category_name ?? '—' }}</td>
                <td class="py-1.5 text-right {{ $isOut ? 'text-rose-600 font-bold' : ($isLow ? 'text-amber-600 font-semibold' : '') }}">
                    {{ $item->quantity_on_hand }} {{ $item->base_unit }}
                </td>
                <td class="py-1.5 text-right text-slate-500">{{ $item->reorder_level }}</td>
                <td class="py-1.5 text-right">PKR {{ number_format($item->cost_price, 2) }}</td>
                <td class="py-1.5 text-right font-medium">PKR {{ number_format($qty * (float)$item->cost_price, 2) }}</td>
                <td class="py-1.5 text-center text-xs">
                    @if($isOut) OUT @elseif($isLow) LOW @else OK @endif
                </td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="border-t-2 border-slate-300 font-bold">
                <td colspan="5" class="py-2 text-right">Total Stock Value</td>
                <td class="py-2 text-right">PKR {{ number_format($totalStockValue, 2) }}</td>
                <td></td>
            </tr>
        </tfoot>
    </table>

</body>
</html>
