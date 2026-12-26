<?php

namespace App\Exports;

/**
 * Mencegah formula injection (CWE-1236) saat berkas Excel dibuka di spreadsheet.
 */
final class SpreadsheetSanitizer
{
    public static function cell(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        if (preg_match('/^[=+\-@\t\r]/', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }
}
