<?php

namespace App\Models\Concerns;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Writes a line in the shop's activity log when a customer or a transaction
 * is created, changed or deleted, with who did it. This protects the owner
 * when an amount is disputed.
 */
trait RecordsActivity
{
    protected static function bootRecordsActivity(): void
    {
        static::created(fn (Model $model) => static::recordActivity($model, 'created'));
        static::updated(function (Model $model) {
            // a restore only changes deleted_at: nothing worth a log line
            if (array_diff(array_keys($model->getChanges()), ['deleted_at', 'updated_at']) !== []) {
                static::recordActivity($model, 'updated');
            }
        });
        static::deleted(fn (Model $model) => static::recordActivity($model, 'deleted'));
    }

    /** A log line for something that is not a plain create/update/delete (e.g. "unlocked"). */
    public function logActivity(string $action): void
    {
        static::recordActivity($this, $action);
    }

    protected static function recordActivity(Model $model, string $action): void
    {
        if ($model instanceof Transaction) {
            $properties = [
                'customer' => $model->customer?->name,
                'type' => $model->type?->value,
                'amount' => (string) $model->amount,
            ];
            if ($action === 'updated' && $model->wasChanged('amount')) {
                $properties['old_amount'] = number_format((float) $model->getOriginal('amount'), 2, '.', '');
            }
            $subject = 'transaction';
        } elseif ($model instanceof Customer) {
            $properties = ['customer' => $model->name];
            $subject = 'customer';
        } else {
            return;
        }

        ActivityLog::create([
            'shop_id' => $model->shop_id,
            'user_id' => Auth::id(),
            'action' => $action,
            'subject_type' => $subject,
            'subject_id' => $model->getKey(),
            'properties' => $properties,
        ]);
    }
}
