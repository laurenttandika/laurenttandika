<?php

namespace App\Support;

/**
 * Formatting helpers for whole-shilling (TZS) amounts stored as integers.
 */
class Money
{
    public static function tzs(int|string|null $amount): string
    {
        return 'TZS '.number_format((int) $amount);
    }
}
