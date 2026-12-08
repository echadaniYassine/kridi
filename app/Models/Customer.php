<?php

namespace App\Models;

use App\Models\Concerns\BelongsToShop;
use App\Support\Phone;
use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['name', 'phone', 'note'])]
class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use BelongsToShop, HasFactory, SoftDeletes;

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