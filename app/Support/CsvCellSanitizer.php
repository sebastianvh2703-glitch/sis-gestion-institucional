<?php

declare(strict_types=1);

namespace App\Support;

final class CsvCellSanitizer
{
    public static function sanitize(mixed $value): string
    {
        $cell = (string) $value;
        $startsWithControl = $cell !== '' && in_array($cell[0], ["\t", "\r"], true);
        $startsWithFormula = preg_match('/^[\x00-\x20]*[=+\-@]/', $cell) === 1;

        return $startsWithControl || $startsWithFormula ? "'".$cell : $cell;
    }
}
