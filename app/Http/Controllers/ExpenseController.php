<?php

namespace App\Http\Controllers;

use App\Models\ExpenseEntry;
use App\Models\Sale;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function index(Request $request): View
    {
        $month = $request->integer('month') ?: now()->month;
        $year  = $request->integer('year')  ?: now()->year;

        $from = Carbon::create($year, $month, 1)->startOfMonth();
        $to   = $from->copy()->endOfMonth();

        $entries = ExpenseEntry::query()
            ->with('user')
            ->whereBetween('entry_date', [$from, $to])
            ->orderByDesc('entry_date')
            ->get();

        $monthRevenue = (float) Sale::query()
            ->where('status', 'posted')
            ->whereBetween('sold_at', [$from, $to])
            ->sum('total');

        $byCategory    = $entries->groupBy('category')->map(fn ($g) => (float) $g->sum('amount'));
        $totalExpenses = (float) $entries->sum('amount');
        $categories    = ExpenseEntry::categories();

        return view('expenses.index', compact(
            'entries', 'byCategory', 'totalExpenses', 'monthRevenue',
            'categories', 'month', 'year', 'from', 'to'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'entry_date'  => ['required', 'date'],
            'amount'      => ['required', 'numeric', 'min:0.01'],
            'category'    => ['required', 'string', 'in:personal,investment,operational,other'],
            'description' => ['required', 'string', 'max:255'],
            'notes'       => ['nullable', 'string', 'max:1000'],
        ]);

        ExpenseEntry::create([...$validated, 'user_id' => auth()->id()]);

        return back()->with('success', 'Expense recorded.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $entry = ExpenseEntry::findOrFail($id);

        if ($entry->user_id !== auth()->id() && ! auth()->user()->hasRole('admin')) {
            abort(403);
        }

        $entry->delete();

        return back()->with('success', 'Entry deleted.');
    }
}
