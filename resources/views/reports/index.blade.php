@extends('layouts.app', ['title' => 'Reports'])

@section('content')
<div class="space-y-5">
    <x-page-header title="Reports" description="Operational reports for sales, inventory, and audit." />

    <div class="grid gap-4 sm:grid-cols-3 lg:grid-cols-5">
        <a href="{{ route('reports.sales') }}"
           class="group rounded-xl border border-slate-200/80 bg-white p-6 shadow-sm transition-all hover:border-indigo-300 hover:shadow-md dark:border-slate-800 dark:bg-slate-900 dark:hover:border-indigo-500">
            <div class="mb-4 flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 [&>svg]:h-5 [&>svg]:w-5 dark:bg-indigo-900/30 dark:text-indigo-400"
                 x-html="$icon('chartBar')"></div>
            <h3 class="font-semibold text-slate-900 dark:text-white">Daily Sales Report</h3>
            <p class="mt-1.5 text-sm leading-relaxed text-slate-500 dark:text-slate-400">
                Revenue, transaction count, top products, payment breakdown, and daily trend.
            </p>
            <p class="mt-4 text-xs font-medium text-indigo-600 group-hover:underline dark:text-indigo-400">View report →</p>
        </a>

        <a href="{{ route('reports.inventory') }}"
           class="group rounded-xl border border-slate-200/80 bg-white p-6 shadow-sm transition-all hover:border-emerald-300 hover:shadow-md dark:border-slate-800 dark:bg-slate-900 dark:hover:border-emerald-500">
            <div class="mb-4 flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 [&>svg]:h-5 [&>svg]:w-5 dark:bg-emerald-900/30 dark:text-emerald-400"
                 x-html="$icon('archiveBox')"></div>
            <h3 class="font-semibold text-slate-900 dark:text-white">Inventory Report</h3>
            <p class="mt-1.5 text-sm leading-relaxed text-slate-500 dark:text-slate-400">
                Current stock levels, stock value, low/out-of-stock items by category.
            </p>
            <p class="mt-4 text-xs font-medium text-indigo-600 group-hover:underline dark:text-indigo-400">View report →</p>
        </a>

        <a href="{{ route('reports.overrides') }}"
           class="group rounded-xl border border-slate-200/80 bg-white p-6 shadow-sm transition-all hover:border-amber-300 hover:shadow-md dark:border-slate-800 dark:bg-slate-900 dark:hover:border-amber-500">
            <div class="mb-4 flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-600 [&>svg]:h-5 [&>svg]:w-5 dark:bg-amber-900/30 dark:text-amber-400"
                 x-html="$icon('exclamationTriangle')"></div>
            <h3 class="font-semibold text-slate-900 dark:text-white">Price Override Audit</h3>
            <p class="mt-1.5 text-sm leading-relaxed text-slate-500 dark:text-slate-400">
                All price overrides by date range, user, product, and discount totals.
            </p>
            <p class="mt-4 text-xs font-medium text-indigo-600 group-hover:underline dark:text-indigo-400">View report →</p>
        </a>

        <a href="{{ route('reports.damage') }}"
           class="group rounded-xl border border-slate-200/80 bg-white p-6 shadow-sm transition-all hover:border-rose-300 hover:shadow-md dark:border-slate-800 dark:bg-slate-900 dark:hover:border-rose-500">
            <div class="mb-4 flex h-10 w-10 items-center justify-center rounded-xl bg-rose-50 text-rose-600 [&>svg]:h-5 [&>svg]:w-5 dark:bg-rose-900/30 dark:text-rose-400"
                 x-html="$icon('xCircle')"></div>
            <h3 class="font-semibold text-slate-900 dark:text-white">Damage Report</h3>
            <p class="mt-1.5 text-sm leading-relaxed text-slate-500 dark:text-slate-400">
                Damaged stock write-offs by product, with estimated loss value at cost price.
            </p>
            <p class="mt-4 text-xs font-medium text-indigo-600 group-hover:underline dark:text-indigo-400">View report →</p>
        </a>

        <a href="{{ route('reports.annual') }}"
           class="group rounded-xl border border-slate-200/80 bg-white p-6 shadow-sm transition-all hover:border-purple-300 hover:shadow-md dark:border-slate-800 dark:bg-slate-900 dark:hover:border-purple-500">
            <div class="mb-4 flex h-10 w-10 items-center justify-center rounded-xl bg-purple-50 text-purple-600 [&>svg]:h-5 [&>svg]:w-5 dark:bg-purple-900/30 dark:text-purple-400"
                 x-html="$icon('receiptPercent')"></div>
            <h3 class="font-semibold text-slate-900 dark:text-white">Annual P&amp;L + Zakat</h3>
            <p class="mt-1.5 text-sm leading-relaxed text-slate-500 dark:text-slate-400">
                Yearly revenue, purchases, expenses, net profit, and zakatable asset snapshot.
            </p>
            <p class="mt-4 text-xs font-medium text-indigo-600 group-hover:underline dark:text-indigo-400">View report →</p>
        </a>
    </div>
</div>
@endsection
