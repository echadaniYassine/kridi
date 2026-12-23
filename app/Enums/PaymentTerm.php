<?php

namespace App\Enums;

use Illuminate\Support\Carbon;

/** When a credit must be paid back, counted from the day it was given. */
enum PaymentTerm: string
{
    case Days7 = '7';
    case Days15 = '15';
    case Days30 = '30';
    case Days60 = '60';
    case EndOfMonth = 'eom';

    public function label(): string
    {
        return match ($this) {
            self::EndOfMonth => __('Fin du mois'),
            default => __(':days jours', ['days' => $this->value]),
        };
    }

    /** Due date of a credit given on $day. */
    public function dueDate(Carbon $day): Carbon
    {
        return match ($this) {
            self::EndOfMonth => $day->copy()->endOfMonth()->startOfDay(),
            default => $day->copy()->startOfDay()->addDays((int) $this->value),
        };
    }
}
