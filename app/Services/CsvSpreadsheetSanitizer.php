<?php

namespace App\Services;

class CsvSpreadsheetSanitizer
{
    /**
     * @param  array<int, mixed>  $row
     * @return array<int, mixed>
     */
    public function sanitizeRow(array $row): array
    {
        return array_map(static function (mixed $value): mixed {
            if (is_string($value) && preg_match('/^\s*[=+\-@]/u', $value) === 1) {
                return "'".$value;
            }

            return $value;
        }, $row);
    }
}
