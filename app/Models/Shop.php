<?php

namespace App\Models;

use App\Enums\BusinessType;
use App\Enums\Permission;
use App\Enums\Role;
use Database\Factories\ShopFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['name', 'business_type', 'phone', 'address', 'ice'])]
class Shop extends Model
{
    /** @use HasFactory<ShopFactory> */
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'business_type' => BusinessType::class,
            'paid_until' => 'date',
            'cashier_permissions' => 'array',
        ];
    }

    /** What cashiers of this shop may do (owner's choice, safe defaults otherwise). */
    /** Free trial for a new shop, then paid months (cash, entered by the admin). */
    public const TRIAL_DAYS = 30;

    /** Subscription still running (null = no limit). After it ends the shop can view, export and take payments, not add credit. */
    public function isActive(): bool
    {
        return $this->paid_until === null || $this->paid_until->gte(today());
    }

    public function daysLeft(): ?int
    {
        return $this->paid_until === null ? null : (int) today()->diffInDays($this->paid_until, false);
    }

    public function subscriptionPayments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class)->latest('id');
    }

    public function cashierCan(Permission $permission): bool
    {
        $saved = $this->cashier_permissions ?? [];

        return (bool) ($saved[$permission->value] ?? Permission::cashierDefaults()[$permission->value]);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function owner(): HasOne
    {
        return $this->hasOne(User::class)->where('role', Role::Owner->value)->oldestOfMany();
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }
}
