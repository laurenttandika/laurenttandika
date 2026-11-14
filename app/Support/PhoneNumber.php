<?php

namespace App\Support;

/**
 * Tanzanian mobile number normalisation.
 *
 * Accepts 07XXXXXXXX, 06XXXXXXXX, 7XXXXXXXX, 2557XXXXXXXX and +2557XXXXXXXX
 * (with optional spaces, dashes, dots or brackets) and normalises them to
 * the E.164 format +255XXXXXXXXX.
 */
class PhoneNumber
{
    public static function normalize(?string $input): ?string
    {
        if ($input === null) {
            return null;
        }

        $digits = preg_replace('/[\s\-\.\(\)]/', '', trim($input));

        if ($digits === null || $digits === '') {
            return null;
        }

        if (str_starts_with($digits, '+')) {
            $digits = substr($digits, 1);
        } elseif (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        if (! ctype_digit($digits)) {
            return null;
        }

        $local = match (true) {
            strlen($digits) === 12 && str_starts_with($digits, '255') => substr($digits, 3),
            strlen($digits) === 10 && str_starts_with($digits, '0') => substr($digits, 1),
            strlen($digits) === 9 => $digits,
            default => null,
        };

        if ($local === null || ! preg_match('/^[67]\d{8}$/', $local)) {
            return null;
        }

        return '+255'.$local;
    }

    /**
     * Human-friendly local format: 0712 345 678.
     */
    public static function display(?string $normalized): string
    {
        if ($normalized === null || ! str_starts_with($normalized, '+255') || strlen($normalized) !== 13) {
            return (string) $normalized;
        }

        $local = '0'.substr($normalized, 4);

        return substr($local, 0, 4).' '.substr($local, 4, 3).' '.substr($local, 7);
    }
}
