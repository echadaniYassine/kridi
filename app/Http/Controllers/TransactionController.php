<?php

namespace App\Http\Controllers;

use App\Enums\TransactionType;
use App\Http\Requests\TransactionRequest;
use App\Models\Customer;
use App\Models\Transaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function create(Request $request, Customer $customer): View
    {
        Gate::authorize('update', $customer);

        $transaction = new Transaction([
            'type' => TransactionType::tryFrom((string) $request->query('type')) ?? TransactionType::Credit,
            'occurred_at' => now(),
        ]);

        return view('transactions.create', [
            'customer' => $customer,
            'transaction' => $transaction,
            'baseBalance' => $customer->balance(),
        ]);
    }

    public function store(TransactionRequest $request, Customer $customer): RedirectResponse
    {
        Gate::authorize('update', $customer);

        $customer->transactions()->create($request->payload());

        return redirect()->route('customers.show', $customer)->with('status', __('Opération enregistrée.'));
    }

    public function edit(Transaction $transaction): View
    {
        Gate::authorize('update', $transaction);

        $customer = $transaction->customer;

        return view('transactions.edit', [
            'customer' => $customer,
            'transaction' => $transaction,
            // balance as if this operation did not exist, so the preview stays correct
            'baseBalance' => (float) $customer->balance() - $transaction->signedAmount(),
        ]);
    }

    public function update(TransactionRequest $request, Transaction $transaction): RedirectResponse
    {
        Gate::authorize('update', $transaction);

        $transaction->update($request->payload($transaction));

        return redirect()->route('customers.show', $transaction->customer_id)->with('status', __('Opération modifiée.'));
    }

    public function destroy(Transaction $transaction): RedirectResponse
    {
        Gate::authorize('delete', $transaction);

        $transaction->delete(); // soft delete: kept in the database, excluded from balances

        return redirect()->route('customers.show', $transaction->customer_id)->with('status', __('Opération supprimée.'));
    }
}