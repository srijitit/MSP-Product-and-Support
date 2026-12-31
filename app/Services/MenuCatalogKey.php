<?php

namespace App\Services;

class MenuCatalogKey
{
    public static function make(
        int $categoryId,
        string $name,
        string $dietaryType,
        string $servingSize,
        ?int $servingCapacity
    ): string {
        return hash('sha256', implode('|', [
            $categoryId,
            mb_strtolower(trim($name)),
            mb_strtolower(trim($dietaryType)),
            mb_strtolower(trim($servingSize)),
            $servingCapacity ?? '',
        ]));
    }
}
