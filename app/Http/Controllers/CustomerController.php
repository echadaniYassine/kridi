<?php

namespace App\Http\Controllers;

use App\Http\Requests\CustomerRequest;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $digits = preg_replace('/\D+/', '', $search);
        $sort = in_array($request->query('sort'), ['name', 'recent'], true) ? $request->query('sort') : 'debt';

        $customers = Customer::query()
            ->withBalance()
            ->withMax('transactions as last_at', 'occurred_at')
            ->with('shop')
            ->when($search !== '', function ($query) use ($search, $digits) {
                $query->where(function ($where) use ($search, $digits) {
                    $where->where('name', 'like', '%'.$search.'%');

                    if ($digits !== '') {
                        // "0612" also finds 212612...
                        $where->orWhere('phone', 'like', '%'.ltrim($digits, '0').'%');
                    }
                });
            })
            ->when($sort === 'debt', fn ($q) => $q->orderByDesc('balance'))
            ->when($sort === 'recent', fn ($q) => $q->latest())
            ->orderBy('name')->paginate(30)
            ->withQueryString();

        return view('customers.index', compact('customers', 'search', 'sort'));
    }

    public function create(): View
    {
        return view('customers.create', ['customer' => new Customer]);
    }

    public function store(CustomerRequest $request): RedirectResponse
    {
        $customer = Customer::create($request->validated());

        return redirect()->route('customers.show', $customer)->with('status', __('Client ajouté.'));
    }

    public function show(Customer $customer): View
    {
        Gate::authorize('view', $customer);

        $totals = $customer->totals();
        $locale = app()->getLocale() === 'ar' ? 'ar' : 'fr';
        $otherLocale = $locale === 'ar' ? 'fr' : 'ar';

        return view('customers.show', [
            'customer' => $customer,
            'totals' => $totals,
            'transactions' => $customer->transactions()->with('creator')->latest('occurred_at')->latest('id')->paginate(20),
            'reminders' => [
                'main' => $customer->reminderUrl($locale, $totals['balance']),
                'other' => $customer->reminderUrl($otherLocale, $totals['balance']),
                'otherLocale' => $otherLocale,
            ],
        ]);
    }

    public function edit(Customer $customer): View
    {
        Gate::authorize('update', $customer);

        return view('customers.edit', compact('customer'));
    }

    public function update(CustomerRequest $request, Customer $customer): RedirectResponse
    {
        Gate::authorize('update', $customer);

        $customer->update($request->validated());

        return redirect()->route('customers.show', $customer)->with('status', __('Client modifié.'));
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        Gate::authorize('delete', $customer);

        $customer->delete(); // soft delete: the row stays in the database

        return redirect()->route('customers.index')->with('status', __('Client supprimé.'));
    }
}
