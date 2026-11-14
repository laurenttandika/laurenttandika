<?php

namespace App\Support;

/**
 * Neutralises spreadsheet formula injection for user-supplied text in CSV files.
 */
class SpreadsheetSafe
{
    public static function text(?string $value): string
    {
        $value = (string) $value;

        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
