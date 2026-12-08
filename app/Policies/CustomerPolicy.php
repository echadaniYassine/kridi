<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;

/**
 * Second safety layer after the global scope:
 * an owner can only touch their own customers.
 */
class CustomerPolicy
{
    public function view(User $user, Customer $customer): bool
    {
        return $customer->user_id === $user->id;
    }

    public function update(User $user, Customer $customer): bool
    {
        return $customer->user_id === $user->id;
    }

    public function delete(User $user, Customer $customer): bool
    {
        return $customer->user_id === $user->id;
    }
}