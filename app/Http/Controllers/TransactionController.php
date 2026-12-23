<?php

namespace App\Http\Controllers;

use App\Enums\TransactionType;
use App\Http\Requests\TransactionRequest;
use App\Models\Customer;
use App\Models\Transaction;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function create(Request $request, Customer $customer): View
    {
        Gate::authorize('view', $customer);

        $type = TransactionType::tryFrom((string) $request->query('type')) ?? TransactionType::Credit;
        Gate::authorize('create', [Transaction::class, $type]);

        $transaction = new Transaction([
            'type' => $type,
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
        Gate::authorize('view', $customer);
        $type = TransactionType::from($request->validated('type'));
        Gate::authorize('create', [Transaction::class, $type]);

        // Credit limit: a cashier is stopped; the owner can go over it on purpose
        if ($type === TransactionType::Credit && $customer->credit_limit !== null) {
            $after = (float) $customer->balance() + (float) $request->validated('amount');
            $limit = (float) $customer->credit_limit;

            if ($after > $limit && ! ($request->user()->isOwner() && $request->boolean('over_limit'))) {
                throw ValidationException::withMessages([
                    'amount' => __('Plafond dépassé : le solde serait de :after DH pour un plafond de :limit DH.', [
                        'after' => Money::format($after),
                        'limit' => Money::format($limit),
                    ]),
                ]);
            }
        }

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
