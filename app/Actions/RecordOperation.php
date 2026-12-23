<?php

namespace App\Actions;

use App\Enums\TransactionType;
use App\Models\Customer;
use App\Models\Transaction;
use App\Models\User;
use App\Support\CreditStatus;
use App\Support\Money;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Records one credit or payment with every kridi rule, for the web form and for the
 * offline sync alike:
 * - the person may do it (owner, or cashier with the permission)
 * - a credit needs a running subscription and a client who is not blocked
 * - a payment can never be more than what is owed (no advance)
 * - the same uuid sent twice records it once
 */
class RecordOperation
{
    public function handle(User $user, Customer $customer, TransactionType $type, string $amount, CarbonInterface $occurredAt, ?string $note = null, ?string $uuid = null): Transaction
    {
        if ($uuid && ($existing = Transaction::query()->where('uuid', $uuid)->first())) {
            return $existing;
        }

        Gate::forUser($user)->authorize('view', $customer);
        Gate::forUser($user)->authorize('create', [Transaction::class, $type]);

        if ($type === TransactionType::Credit) {
            if (! $customer->shop->isActive()) {
                throw ValidationException::withMessages([
                    'amount' => __('Abonnement terminé le :date : vous pouvez encore voir vos clients et encaisser, mais plus ajouter de crédit.', [
                        'date' => $customer->shop->paid_until->translatedFormat('j M Y'),
                    ]),
                ]);
            }

            // a client who left a month unpaid past the next month's margin can only pay
            if (CreditStatus::forOne($customer->fresh())->blocked) {
                throw ValidationException::withMessages([
                    'amount' => __('Client bloqué : il doit d’abord payer ses anciens mois.'),
                ]);
            }
        } else {
            self::refuseAdvance((float) $customer->balance(), (float) $amount);
        }

        $transaction = new Transaction(['type' => $type, 'amount' => $amount, 'note' => $note, 'occurred_at' => $occurredAt]);
        $transaction->forceFill(['uuid' => $uuid, 'created_by' => $user->id]);

        return $customer->transactions()->save($transaction);
    }

    /** Credit comes first: a payment above the balance is refused. */
    public static function refuseAdvance(float $balance, float $amount): void
    {
        if ($amount > round($balance, 2) + 0.004) {
            throw ValidationException::withMessages([
                'amount' => $balance <= 0
                    ? __('Ce client ne doit rien. Pas d’avance : le crédit vient d’abord.')
                    : __('Le client doit :balance DH : le paiement ne peut pas dépasser ce montant. Pour un paiement plus grand, ajoutez d’abord le crédit.', ['balance' => Money::format($balance)]),
            ]);
        }
    }
}
