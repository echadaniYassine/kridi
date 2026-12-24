<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\Permission;
use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'locale', 'email', 'password'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'disabled_at' => 'datetime',
            'last_login_at' => 'datetime',
            'permissions' => 'array',
            'is_admin' => 'boolean',
        ];
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function isOwner(): bool
    {
        return $this->role === Role::Owner;
    }

    /** The one platform admin: the account named by ADMIN_EMAIL, created by the seeder. Nothing else can become admin. */
    public function isAdmin(): bool
    {
        $email = (string) config('kridi.admin_email');

        return $this->is_admin && $email !== '' && strcasecmp($this->email, $email) === 0 && ! $this->isDisabled();
    }

    public function isDisabled(): bool
    {
        return $this->disabled_at !== null;
    }

    /** Owner: always. Cashier: only what the owner allowed. Disabled: never. */
    public function hasPermission(Permission $permission): bool
    {
        if ($this->isDisabled()) {
            return false;
        }

        // each member has their own switches; the shop's defaults apply until they are set
        return $this->isOwner() || (bool) ($this->permissions[$permission->value] ?? $this->shop?->cashierCan($permission));
    }

    /** Views still use $user->shop_name: it now reads the shop's name. */
    protected function shopName(): Attribute
    {
        return Attribute::get(fn () => $this->shop?->name);
    }

    public function connections(): HasMany
    {
        return $this->hasMany(UserConnection::class)->latest('last_seen_at');
    }
}
