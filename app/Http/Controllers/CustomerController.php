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
        $sort = $request->query('sort') === 'recent' ? 'recent' : 'name';

        $customers = Customer::query()
            ->when($search !== '', function ($query) use ($search, $digits) {
                $query->where(function ($where) use ($search, $digits) {
                    $where->where('name', 'like', '%' . $search . '%');

                    if ($digits !== '') {
                        // "0612" also finds 212612...
                        $where->orWhere('phone', 'like', '%' . ltrim($digits, '0') . '%');
                    }
                });
            })
            ->when($sort === 'recent', fn($q) => $q->latest(), fn($q) => $q->orderBy('name'))
            ->paginate(30)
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

        return view('customers.show', [
            'customer' => $customer,
            'totals' => $customer->totals(),
            'transactions' => $customer->transactions()->latest('occurred_at')->latest('id')->paginate(20),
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
