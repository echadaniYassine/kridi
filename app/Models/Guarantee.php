<?php

namespace App\Models;

use App\Enums\GuaranteeKind;
use App\Enums\GuaranteeStatus;
use App\Models\Concerns\BelongsToShop;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

#[Fillable(['kind', 'amount', 'bank', 'reference', 'due_date', 'note'])]
class Guarantee extends Model
{
    use BelongsToShop, SoftDeletes;

    public const DUE_SOON_DAYS = 7;

    protected static function booted(): void
    {
        static::creating(function (Guarantee $guarantee) {
            $guarantee->created_by ??= Auth::id();
            $guarantee->status ??= GuaranteeStatus::Pending;
        });
    }

    protected function casts(): array
    {
        return [
            'kind' => GuaranteeKind::class,
            'status' => GuaranteeStatus::class,
            'amount' => 'decimal:2',
            'due_date' => 'date',
            'settled_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function settler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'settled_by');
    }

    public function isPending(): bool
    {
        return $this->status === GuaranteeStatus::Pending;
    }

    /** Pending and its date is today, past, or within a week: time to deposit it. */
    public function isToCash(): bool
    {
        return $this->isPending() && $this->due_date && $this->due_date->lte(today()->addDays(self::DUE_SOON_DAYS));
    }
}
