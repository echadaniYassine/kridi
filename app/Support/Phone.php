<?php

namespace App\Support;

/**
 * Phone numbers are stored as digits in international form (212612345678),
 * which is exactly what https://wa.me/<number> needs.
 */
class Phone
{
    public static function normalize(?string $input): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $input);

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);              // 00212... -> 212...
        } elseif (strlen($digits) === 10 && str_starts_with($digits, '0')) {
            $digits = '212'.substr($digits, 1);        // 06... -> 2126...
        }

        return $digits;
    }

    public static function display(?string $stored): string
    {
        if (! $stored) {
            return '';
        }

        // Moroccan numbers back to the local "06 12 34 56 78" form
        if (strlen($stored) === 12 && str_starts_with($stored, '212')) {
            return trim(chunk_split('0'.substr($stored, 3), 2, ' '));
        }

        return '+'.$stored;
    }
}