<?php

namespace App\Services\Analytics;

class Csv
{
    /**
     * Spreadsheet formula injection se bachav: query ya URL "=" jaise
     * character se shuru ho to Excel use formula na samjhe.
     */
    public static function safe(mixed $value): mixed
    {
        if (is_string($value) && $value !== '' && str_contains("=+-@\t\r\n", $value[0])) {
            return "'".$value;
        }

        return $value;
    }

    /** @param resource $stream */
    public static function write($stream, array $row): void
    {
        fputcsv($stream, array_map(self::safe(...), $row), ',', '"', '');
    }
}
