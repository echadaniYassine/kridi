<?php

namespace App\Support;

class Money
{
    /**
     * "1250.5" -> "1 250,50". Amounts come from MySQL as exact decimal strings;
     * float is only used here for display, never for storing or adding money.
     *
     * The thousands separator is a narrow no-break space on screens; the PDF
     * passes a normal no-break space because its fonts lack the narrow one.
     */
    public static function format(string|int|float|null $amount, string $thousands = "\u{202F}"): string
    {
        return number_format((float) $amount, 2, ',', $thousands);
    }
}