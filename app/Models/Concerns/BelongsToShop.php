<?php

namespace App\Models\Concerns;

use App\Models\Shop;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/**
 * Every model that belongs to a shop uses this trait:
 * - queries only return the logged-in user's shop rows (global scope)
 * - new rows get the logged-in user's shop_id automatically
 * Owner and cashiers of the same shop see the same data.
 */
trait BelongsToShop
{
    protected static function bootBelongsToShop(): void
    {
        static::addGlobalScope('shop', function (Builder $query) {
            if ($shopId = Auth::user()?->shop_id) {
                $query->where($query->qualifyColumn('shop_id'), $shopId);
            }
        });

        static::creating(function (Model $model) {
            if (! $model->shop_id && ($shopId = Auth::user()?->shop_id)) {
                $model->shop_id = $shopId;
            }
        });
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }
}
