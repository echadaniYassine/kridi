<?php

namespace App\Models;

use App\Enums\TransactionType;
use App\Models\Concerns\BelongsToShop;
use Database\Factories\TransactionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['type', 'amount', 'note', 'occurred_at'])]
class Transaction extends Model
{
    /** @use HasFactory<TransactionFactory> */
    use BelongsToShop, HasFactory, SoftDeletes;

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
        // user_id always comes from the customer, so the two can never disagree
        static::creating(function (Transaction $transaction) {
            $transaction->user_id = $transaction->customer->user_id;
        });
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    /** +85,00 for a credit, −200,00 for a payment */
    public function signedAmount(): float
    {
        return $this->type === TransactionType::Credit ? (float) $this->amount : -(float) $this->amount;
    }
}