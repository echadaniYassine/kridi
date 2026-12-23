<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Enums\TransactionType;
use App\Models\Transaction;
use App\Models\User;

class TransactionPolicy
{
    /** A credit needs "add credit", a payment needs "take payment" (owner: always). */
    public function create(User $user, TransactionType $type): bool
    {
        return $user->hasPermission(match ($type) {
            TransactionType::Credit => Permission::AddCredit,
            TransactionType::Payment => Permission::TakePayment,
        });
    }

    /**
     * Edit or delete needs the permission. The credits of a blocked client are locked:
     * the app has worked out the months and the debt from them, so nobody changes them by accident
     * (payments can still be corrected).
     */
    public function update(User $user, Transaction $transaction): bool
    {
        return $transaction->shop_id === $user->shop_id
            && $user->hasPermission(Permission::EditDelete)
            && ! ($transaction->type === TransactionType::Credit && $transaction->customer->isBlocked());
    }

    public function delete(User $user, Transaction $transaction): bool
    {
        return $this->update($user, $transaction);
    }
}
