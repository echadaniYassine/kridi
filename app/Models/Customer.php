<?php

namespace App\Models;

use App\Enums\TransactionType;
use App\Models\Concerns\BelongsToShop;
use App\Models\Concerns\RecordsActivity;
use App\Support\CreditStatus;
use App\Support\Money;
use App\Support\Phone;
use Carbon\CarbonInterface;
use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[Fillable(['first_name', 'last_name', 'phone', 'address', 'note'])]
class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use BelongsToShop, HasFactory, RecordsActivity, SoftDeletes;

    protected function casts(): array
    {
        return [
            'credit_unlocked_until' => 'date',
            'whatsapp_consent_at' => 'datetime',
            'last_reminded_at' => 'datetime', // from withMax('reminders as last_reminded_at')
            'share_token_created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // `name` keeps the full name, so search, lists and PDFs keep working with one column
        static::creating(function (Customer $customer) {
            $customer->uuid ??= (string) Str::uuid7(); // a phone offline may have chosen it already
            $customer->whatsapp_consent_at ??= now(); // reminders are allowed by default
        });

        static::saving(function (Customer $customer) {
            // code that only sets `name` (imports, old tests): split it the same way the migration did
            $onlyName = $customer->isDirty('name') && ! $customer->isDirty(['first_name', 'last_name']);
            if (($onlyName || trim((string) $customer->first_name) === '') && trim((string) $customer->name) !== '') {
                $parts = preg_split('/\s+/u', trim($customer->name), 2);
                $customer->first_name = $parts[0];
                $customer->last_name = $parts[1] ?? null;
            }
            $customer->first_name = trim((string) $customer->first_name);
            $customer->last_name = trim((string) $customer->last_name) ?: null;
            $customer->name = trim($customer->first_name.' '.$customer->last_name);
        });
    }

    /** The owner let this blocked client take credit again, and it still holds today. */
    /** Blocked by the monthly rule (and not unlocked by the owner). Worked out once per request. */
    public function isBlocked(): bool
    {
        if (! array_key_exists('blocked', $this->getAttributes())) {
            CreditStatus::forOne($this);
        }

        return (bool) $this->blocked;
    }

    public function isUnlocked(): bool
    {
        return $this->credit_unlocked_until !== null && $this->credit_unlocked_until->gte(today());
    }

    /** A statement link works for this many days, then the shop sends a new one. */
    public const SHARE_DAYS = 7;

    public function shareExpiresAt(): ?CarbonInterface
    {
        return $this->share_token_created_at?->copy()->addDays(self::SHARE_DAYS);
    }

    public function shareIsActive(): bool
    {
        return $this->share_token !== null && $this->shareExpiresAt()?->isFuture() === true;
    }

    /** Public link to this customer's statement, or null when sharing is off or the link expired. */
    public function shareUrl(): ?string
    {
        return $this->shareIsActive() ? route('statement.public', $this->share_token) : null;
    }

    public function hasConsent(): bool
    {
        return $this->whatsapp_consent_at !== null;
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(Receipt::class)->latest('month');
    }

    public function reminders(): HasMany
    {
        return $this->hasMany(Reminder::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /** Adds a `balance` column (credits − payments) to each customer in the query. */
    public function scopeWithBalance(Builder $query): void
    {
        $query->addSelect([
            'balance' => Transaction::query()
                ->selectRaw('COALESCE(SUM(CASE WHEN type = ? THEN amount ELSE -amount END), 0)', [TransactionType::Credit->value])
                ->whereColumn('transactions.customer_id', 'customers.id'),
        ]);
    }

    /**
     * Totals computed by the database from the transactions (never stored).
     * Deleted transactions are excluded by SoftDeletes.
     *
     * @return array{credit: string, payment: string, balance: string}
     */
    public function totals(): array
    {
        $row = $this->transactions()
            ->toBase()
            ->selectRaw('COALESCE(SUM(CASE WHEN type = ? THEN amount ELSE 0 END), 0) as credit', [TransactionType::Credit->value])
            ->selectRaw('COALESCE(SUM(CASE WHEN type = ? THEN amount ELSE 0 END), 0) as payment', [TransactionType::Payment->value])
            ->first();

        $credit = (float) $row->credit;
        $payment = (float) $row->payment;

        return [
            'credit' => number_format($credit, 2, '.', ''),
            'payment' => number_format($payment, 2, '.', ''),
            'balance' => number_format($credit - $payment, 2, '.', ''),
        ];
    }

    /** What the customer owes right now, e.g. "1250.00" (negative = shop owes them). */
    public function balance(): string
    {
        return $this->totals()['balance'];
    }

    /** WhatsApp link with the reminder text ready, or null if there is no phone or no debt. */
    public function reminderUrl(string $locale, string $balance): ?string
    {
        if (! $this->phone || (float) $balance <= 0) {
            return null;
        }

        $text = __('Bonjour :name, c’est :shop. Petit rappel : votre crédit chez nous est de :amount DH. Merci !', [
            'name' => $this->name,
            'shop' => $this->shop->name,
            'amount' => Money::format($balance),
        ], $locale);

        if ($link = $this->shareUrl()) {
            $text .= ' '.__('Votre relevé : :url', ['url' => $link], $locale);
        }

        return 'https://wa.me/'.$this->phone.'?text='.rawurlencode($text);
    }

    /** "06 12 34 56 78" for screens; the raw digits stay in `phone`. */
    protected function phoneDisplay(): Attribute
    {
        return Attribute::get(fn () => Phone::display($this->phone));
    }

    /** Two letters for the avatar circle. */
    protected function initials(): Attribute
    {
        return Attribute::get(function () {
            $words = preg_split('/\s+/u', trim($this->name)) ?: [];

            return mb_strtoupper(collect($words)->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode(''));
        });
    }
}
