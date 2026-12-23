<?php

namespace App\Models;

use App\Models\Concerns\BelongsToShop;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['shop_id', 'month', 'credit_total', 'credit_count', 'due_date', 'paid_at', 'days_late', 'lines'])]
class Receipt extends Model
{
    use BelongsToShop, SoftDeletes;

    protected function casts(): array
    {
        return [
            'month' => 'date',
            'credit_total' => 'decimal:2',
            'due_date' => 'date',
            'paid_at' => 'datetime',
            'days_late' => 'integer',
            'lines' => 'array',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function onTime(): bool
    {
        return $this->days_late === 0;
    }

    public function fileName(): string
    {
        return 'recu-'.$this->month->format('Y-m').'-client-'.$this->customer_id.'.pdf';
    }
}
