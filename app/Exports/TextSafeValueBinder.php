<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;

/**
 * Integers are written as numbers; everything else is written as literal
 * text so user input can never become a spreadsheet formula and phone
 * numbers keep their leading zero.
 */
trait TextSafeValueBinder
{
    public function bindValue(Cell $cell, mixed $value): bool
    {
        if (is_int($value) || is_float($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_NUMERIC);

            return true;
        }

        if ($value === null) {
            return (new DefaultValueBinder)->bindValue($cell, $value);
        }

        $cell->setValueExplicit((string) $value, DataType::TYPE_STRING);

        return true;
    }
}
