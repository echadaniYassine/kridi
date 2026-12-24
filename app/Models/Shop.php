<?php

namespace App\Models;

use App\Enums\BusinessType;
use App\Enums\Permission;
use App\Enums\Role;
use Carbon\CarbonInterface;
use Database\Factories\ShopFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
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
            'suspended_at' => 'datetime',
            'cashier_permissions' => 'array',
        ];
    }

    /** Free trial for a new shop, then paid months (cash, entered by the admin). */
    public const TRIAL_DAYS = 30;

    /** Subscription running and not stopped by the admin (paid_until null = no limit). Otherwise the whole app is locked. */
    public function isActive(): bool
    {
        return $this->allows(today()) && $this->suspended_at === null;
    }

    /**
     * Was the shop allowed to work on that day? Used for what was typed offline:
     * items made while the shop was paid are still saved when they arrive later.
     */
    public function allows(CarbonInterface $day): bool
    {
        if ($this->suspended_at !== null && $day->gt($this->suspended_at)) {
            return false;
        }

        return $this->paid_until === null || $day->lt($this->paid_until->copy()->addDay()->startOfDay());
    }

    public function daysLeft(): ?int
    {
        return $this->paid_until === null ? null : (int) today()->diffInDays($this->paid_until, false);
    }

    /** Shops that use Kridi (not the admin's own). */
    public function scopeCustomerShops(Builder $query): void
    {
        $query->whereDoesntHave('users', fn (Builder $q) => $q->where('is_admin', true));
    }

    public function scopeRunning(Builder $query): void
    {
        $query->whereNull('suspended_at')->where(fn (Builder $q) => $q->whereNull('paid_until')->orWhereDate('paid_until', '>=', today()));
    }

    public function scopeStopped(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q->whereNotNull('suspended_at')->orWhereDate('paid_until', '<', today()));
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
