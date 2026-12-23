<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;

/**
 * Second safety layer after the global scope:
 * a user can only touch customers of their own shop.
 * (Cashier limits come in the next step.)
 */
class CustomerPolicy
{
    public function view(User $user, Customer $customer): bool
    {
        return $customer->shop_id === $user->shop_id;
    }

    public function update(User $user, Customer $customer): bool
    {
        return $customer->shop_id === $user->shop_id;
    }

    public function delete(User $user, Customer $customer): bool
    {
        return $customer->shop_id === $user->shop_id;
    }
}
