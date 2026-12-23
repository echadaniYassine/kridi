<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A cash payment for the Kridi subscription, recorded by the platform admin. */
#[Fillable(['amount', 'paid_until', 'note'])]
class SubscriptionPayment extends Model
{
    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'paid_until' => 'date'];
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
