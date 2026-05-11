<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\CustomerLedgerEntry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $q = $request->string('q')->trim();

        $customers = Customer::query()
            ->when($q->isNotEmpty(), fn ($query) => $query
                ->where('name', 'like', "%{$q}%")
                ->orWhere('phone', 'like', "%{$q}%")
            )
            ->orderBy('name')
            ->paginate(30)
            ->withQueryString();

        return view('customers.index', compact('customers', 'q'));
    }

    public function search(Request $request): JsonResponse
    {
        $q = $request->string('q')->trim();

        if ($q->isEmpty()) {
            return response()->json([]);
        }

        $customers = Customer::query()
            ->where('is_active', true)
            ->where(function ($query) use ($q) {
                $query->where('name', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%");
            })
            ->select('id', 'name', 'phone')
            ->limit(10)
            ->get();

        return response()->json($customers);
    }

    public function create(): View
    {
        return view('customers.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'    => ['required', 'string', 'max:255'],
            'phone'   => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'notes'   => ['nullable', 'string', 'max:1000'],
        ]);

        $customer = Customer::create($validated);

        return redirect()->route('customers.show', $customer->id)->with('success', 'Customer created.');
    }

    public function show(int $id): View
    {
        $customer = Customer::findOrFail($id);

        $entries = CustomerLedgerEntry::query()
            ->where('customer_id', $id)
            ->with(['recorder', 'sale'])
            ->orderByDesc('entry_date')
            ->paginate(30);

        $totalDebit  = (float) CustomerLedgerEntry::where('customer_id', $id)->where('entry_type', 'debit')->sum('amount');
        $totalCredit = (float) CustomerLedgerEntry::where('customer_id', $id)->where('entry_type', 'credit')->sum('amount');
        $balance     = round($totalDebit - $totalCredit, 2);

        return view('customers.show', compact('customer', 'entries', 'totalDebit', 'totalCredit', 'balance'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $customer = Customer::findOrFail($id);

        $validated = $request->validate([
            'name'      => ['required', 'string', 'max:255'],
            'phone'     => ['nullable', 'string', 'max:30'],
            'address'   => ['nullable', 'string', 'max:500'],
            'notes'     => ['nullable', 'string', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $customer->update($validated);

        return back()->with('success', 'Customer updated.');
    }

    public function recordPayment(Request $request, int $id): RedirectResponse
    {
        $customer = Customer::findOrFail($id);

        $validated = $request->validate([
            'amount'      => ['required', 'numeric', 'min:0.01'],
            'description' => ['nullable', 'string', 'max:255'],
            'entry_date'  => ['required', 'date'],
        ]);

        CustomerLedgerEntry::create([
            'customer_id' => $customer->id,
            'entry_type'  => 'credit',
            'amount'      => $validated['amount'],
            'description' => $validated['description'] ?: 'Payment received',
            'sale_id'     => null,
            'recorded_by' => auth()->id(),
            'entry_date'  => $validated['entry_date'],
        ]);

        return back()->with('success', 'Payment of PKR '.number_format($validated['amount'], 2).' recorded.');
    }
}
