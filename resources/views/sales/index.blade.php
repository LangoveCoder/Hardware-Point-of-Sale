@extends('layouts.app', ['title' => 'Sales History'])

@section('content')
<div class="space-y-5">
    <x-page-header title="Sales History" description="Browse and void completed transactions."/>

    {{-- Filters --}}
    <form method="GET" action="{{ route('sales.index') }}" class="flex flex-wrap gap-2">
        <input type="date" name="from" value="{{ request('from') }}"
               class="h-9 rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-700 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
        <input type="date" name="to" value="{{ request('to') }}"
               class="h-9 rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-700 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
        <select name="status"
                class="h-9 rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-700 transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
            <option value="">All statuses</option>
            <option value="posted" @selected(request('status') === 'posted')>Posted</option>
            <option value="void"   @selected(request('status') === 'void')>Void</option>
        </select>
        <button type="submit"
                class="inline-flex h-9 items-center gap-2 rounded-lg bg-indigo-600 px-4 text-sm font-medium text-white shadow-sm hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-600">
            Filter
        </button>
        @if(request()->hasAny(['from','to','status','cashier']))
        <a href="{{ route('sales.index') }}"
           class="inline-flex h-9 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm text-slate-600 transition-colors hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
            Clear
        </a>
        @endif
    </form>

    @if(session('success'))
        <x-alert type="success">{{ session('success') }}</x-alert>
    @endif

    <x-card padding="none">
        @if($sales->isEmpty())
            <div class="p-6">
                <x-empty-state icon="shoppingCart" title="No sales found" description="Try adjusting your filters or complete a sale from the POS." />
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-100 text-left dark:border-slate-800">
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Reference</th>
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Date</th>
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Cashier</th>
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Items</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Total (PKR)</th>
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Payment</th>
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Status</th>
                            <th class="px-5 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($sales as $sale)
                        <tr class="transition-colors hover:bg-slate-50/70 dark:hover:bg-slate-800/50 {{ $sale->status === 'void' ? 'opacity-50' : '' }}">
                            <td class="px-5 py-3 font-mono text-xs font-medium text-slate-700 dark:text-slate-300">{{ $sale->reference }}</td>
                            <td class="px-5 py-3 text-slate-600 dark:text-slate-400">
                                {{ ($sale->sold_at ?? $sale->created_at)->format('d M Y, H:i') }}
                            </td>
                            <td class="px-5 py-3 text-slate-600 dark:text-slate-400">{{ $sale->cashier?->name ?? '—' }}</td>
                            <td class="px-5 py-3 text-slate-600 dark:text-slate-400">
                                {{ $sale->items->where('line_type','!=','component')->count() }} line(s)
                            </td>
                            <td class="px-5 py-3 text-right font-mono font-semibold tabular-nums text-slate-900 dark:text-slate-100">
                                {{ number_format($sale->total, 2) }}
                            </td>
                            <td class="px-5 py-3 capitalize text-slate-600 dark:text-slate-400">{{ $sale->payment_method }}</td>
                            <td class="px-5 py-3">
                                <div class="flex flex-col gap-1">
                                @if($sale->status === 'posted')
                                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/20 dark:bg-emerald-900/30 dark:text-emerald-300 dark:ring-emerald-500/30">Posted</span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-rose-50 px-2 py-0.5 text-xs font-medium text-rose-700 ring-1 ring-inset ring-rose-600/20 dark:bg-rose-900/30 dark:text-rose-300 dark:ring-rose-500/30">Void</span>
                                @endif
                                @if($sale->returns->isNotEmpty())
                                    <span class="inline-flex items-center rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-700 ring-1 ring-inset ring-amber-600/20 dark:bg-amber-900/30 dark:text-amber-300 dark:ring-amber-500/30">
                                        Returned PKR {{ number_format($sale->returns->sum('total_refund'), 2) }}
                                    </span>
                                @endif
                                </div>
                            </td>
                            <td class="px-5 py-3 text-right">
                                <div class="flex items-center justify-end gap-3">
                                    <a href="{{ route('sales.receipt', $sale->id) }}"
                                       class="text-xs font-medium text-indigo-600 hover:underline dark:text-indigo-400">Receipt</a>
                                    @if($sale->status === 'posted' && auth()->user()?->hasAnyRole(['admin','manager']))
                                    <a href="{{ route('sales.return.form', $sale->id) }}"
                                       class="text-xs font-medium text-amber-600 hover:underline dark:text-amber-400">Return</a>
                                    <button type="button"
                                            onclick="voidSale({{ $sale->id }}, '{{ addslashes($sale->reference) }}')"
                                            class="text-xs font-medium text-rose-600 hover:underline dark:text-rose-400">Void</button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-5 py-3 dark:border-slate-800">
                {{ $sales->links() }}
            </div>
        @endif
    </x-card>
</div>

{{-- Void modal --}}
<div id="void-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4 backdrop-blur-sm">
    <div class="w-full max-w-sm rounded-2xl bg-white p-6 shadow-2xl dark:bg-slate-900">
        <h3 class="text-base font-semibold text-slate-900 dark:text-white">Void sale <span id="void-ref" class="font-mono text-indigo-600 dark:text-indigo-400"></span></h3>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">This will restore inventory. Enter a reason to continue.</p>
        <input id="void-reason" type="text" placeholder="Reason (required)"
               class="mt-4 h-10 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm transition-colors hover:border-slate-300 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:placeholder-slate-500">
        <p id="void-error" class="mt-2 hidden text-xs text-rose-600 dark:text-rose-400"></p>
        <div class="mt-5 flex justify-end gap-2">
            <button onclick="closeVoidModal()"
                    class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">Cancel</button>
            <button onclick="confirmVoid()"
                    class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition-colors hover:bg-rose-700 dark:bg-rose-500 dark:hover:bg-rose-600">Void Sale</button>
        </div>
    </div>
</div>

@push('scripts')
<script>
let pendingVoidId = null;

function voidSale(id, ref) {
    pendingVoidId = id;
    document.getElementById('void-ref').textContent = ref;
    document.getElementById('void-reason').value = '';
    document.getElementById('void-error').classList.add('hidden');
    document.getElementById('void-modal').classList.remove('hidden');
    document.getElementById('void-modal').classList.add('flex');
}

function closeVoidModal() {
    document.getElementById('void-modal').classList.add('hidden');
    document.getElementById('void-modal').classList.remove('flex');
    pendingVoidId = null;
}

async function confirmVoid() {
    const reason = document.getElementById('void-reason').value.trim();
    const errEl  = document.getElementById('void-error');
    if (!reason) { errEl.textContent = 'Reason is required.'; errEl.classList.remove('hidden'); return; }

    const res = await fetch(`/sales/${pendingVoidId}/void`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
        },
        body: JSON.stringify({ reason }),
    });

    if (res.ok) {
        closeVoidModal();
        window.location.reload();
    } else {
        const body = await res.json();
        errEl.textContent = body.message || 'Failed to void sale.';
        errEl.classList.remove('hidden');
    }
}
</script>
@endpush
@endsection
