<?php

namespace App\Support;

class Money
{
    /**
     * "1250.5" -> "1 250,50". Amounts come from MySQL as exact decimal strings;
     * float is only used here for display, never for storing or adding money.
     */
    public static function format(string|int|float|null $amount): string
    {
        return number_format((float) $amount, 2, ',', "\u{202F}");
    }
}