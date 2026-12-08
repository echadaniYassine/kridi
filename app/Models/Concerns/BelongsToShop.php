<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/**
 * Every model that belongs to a shop uses this trait:
 * - queries only return the logged-in shop's rows (global scope)
 * - new rows get the logged-in shop's user_id automatically
 */
trait BelongsToShop
{
    protected static function bootBelongsToShop(): void
    {
        static::addGlobalScope('shop', function (Builder $query) {
            if ($userId = Auth::id()) {
                $query->where($query->qualifyColumn('user_id'), $userId);
            }
        });

        static::creating(function (Model $model) {
            if (! $model->user_id && Auth::id()) {
                $model->user_id = Auth::id();
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}