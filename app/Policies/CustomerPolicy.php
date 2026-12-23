<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Customer;
use App\Models\User;

/**
 * Second safety layer after the global scope:
 * a user only touches customers of their own shop,
 * and a cashier only changes or deletes one if the owner allowed it.
 */
class CustomerPolicy
{
    public function view(User $user, Customer $customer): bool
    {
        return $customer->shop_id === $user->shop_id;
    }

    public function update(User $user, Customer $customer): bool
    {
        return $customer->shop_id === $user->shop_id
            && $user->hasPermission(Permission::EditDelete);
    }

    public function delete(User $user, Customer $customer): bool
    {
        return $this->update($user, $customer);
    }
}
