<?php

namespace App\Models;

use App\Enums\TransactionType;
use App\Models\Concerns\BelongsToShop;
use App\Models\Concerns\RecordsActivity;
use App\Support\MonthlyReceipts;
use Database\Factories\TransactionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

#[Fillable(['type', 'amount', 'note', 'occurred_at'])]
class Transaction extends Model
{
    /** @use HasFactory<TransactionFactory> */
    use BelongsToShop, HasFactory, RecordsActivity, SoftDeletes;

    protected function casts(): array
    {
        return [
            'type' => TransactionType::class,
            'amount' => 'decimal:2',
            'occurred_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // shop_id always comes from the customer, so the two can never disagree;
        // created_by remembers who typed it (owner or cashier)
        static::creating(function (Transaction $transaction) {
            $transaction->shop_id = $transaction->customer->shop_id;
            $transaction->created_by ??= Auth::id();
            $transaction->uuid ??= (string) Str::uuid7(); // a phone offline may have chosen it already
        });

        // a month fully paid gets its receipt; a month that is not paid any more loses it
        $receipts = fn (Transaction $transaction) => $transaction->customer && MonthlyReceipts::sync($transaction->customer);
        static::saved($receipts);
        static::deleted($receipts);
        static::restored($receipts);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    /** Who typed this line (owner or cashier). */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** +85,00 for a credit, −200,00 for a payment */
    public function signedAmount(): float
    {
        return $this->type === TransactionType::Credit ? (float) $this->amount : -(float) $this->amount;
    }
}
