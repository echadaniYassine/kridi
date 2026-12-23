<?php

namespace App\Http\Controllers;

use App\Enums\TransactionType;
use App\Http\Requests\TransactionRequest;
use App\Models\Customer;
use App\Models\Transaction;
use App\Support\CreditStatus;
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

        // A client who left a month unpaid past the next month's margin can only pay
        if ($type === TransactionType::Credit && CreditStatus::forOne($customer)->blocked) {
            throw ValidationException::withMessages([
                'amount' => __('Client bloqué : il doit d’abord payer ses anciens mois.'),
            ]);
        }

        // Credit comes first: a payment can never be more than what is owed (no advance)
        if ($type === TransactionType::Payment) {
            $this->refuseAdvance((float) $customer->balance(), (float) $request->validated('amount'));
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

        // the balance without this operation, then check the new amount against it
        $base = (float) $transaction->customer->balance() - $transaction->signedAmount();
        if (TransactionType::from($request->validated('type')) === TransactionType::Payment) {
            $this->refuseAdvance($base, (float) $request->validated('amount'));
        } elseif ($base + (float) $request->validated('amount') < -0.004) {
            throw ValidationException::withMessages(['amount' => __('Le solde deviendrait négatif.')]);
        }

        $transaction->update($request->payload($transaction));

        return redirect()->route('customers.show', $transaction->customer_id)->with('status', __('Opération modifiée.'));
    }

    public function destroy(Transaction $transaction): RedirectResponse
    {
        Gate::authorize('delete', $transaction);

        // removing a credit must not leave payments bigger than what was taken
        if ($transaction->type === TransactionType::Credit
            && (float) $transaction->customer->balance() - (float) $transaction->amount < -0.004) {
            return back()->withErrors(['amount' => __('Supprimez d’abord le paiement : le solde deviendrait négatif.')]);
        }

        $transaction->delete(); // soft delete: kept in the database, excluded from balances

        return redirect()->route('customers.show', $transaction->customer_id)->with('status', __('Opération supprimée.'));
    }

    private function refuseAdvance(float $balance, float $amount): void
    {
        if ($amount > round($balance, 2) + 0.004) {
            throw ValidationException::withMessages([
                'amount' => $balance <= 0
                    ? __('Ce client ne doit rien. Pas d’avance : le crédit vient d’abord.')
                    : __('Le paiement dépasse ce que le client doit (:balance DH).', ['balance' => Money::format($balance)]),
            ]);
        }
    }
}
