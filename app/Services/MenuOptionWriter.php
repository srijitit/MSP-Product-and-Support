<?php

namespace App\Services;

use App\Models\Menu;

class MenuOptionWriter
{
    /**
     * @param  array<int, array<string, mixed>>  $variants
     */
    public function syncVariants(Menu $menu, array $variants): void
    {
        $menu->itemVariants()->delete();

        foreach ($variants as $variant) {
            $name = (string) ($variant['name_en'] ?? $variant['name'] ?? '');
            $priceType = array_key_exists('price_adjustment', $variant)
                ? 'adjustment'
                : ($variant['price_type'] ?? 'fixed');
            $price = $priceType === 'adjustment'
                ? ($variant['price_adjustment'] ?? $variant['price'])
                : $variant['price'];

            $menu->itemVariants()->create([
                'code' => (string) ($variant['id'] ?? $variant['code'] ?? sha1(mb_strtolower($name))),
                'name_en' => $name,
                'name_bn' => $variant['name_bn'] ?? null,
                'price' => $price,
                'price_type' => $priceType,
            ]);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $addons
     */
    public function syncAddons(Menu $menu, array $addons): void
    {
        $menu->itemAddons()->delete();

        foreach ($addons as $addon) {
            $name = (string) ($addon['name_en'] ?? $addon['name'] ?? '');

            $menu->itemAddons()->create([
                'code' => (string) ($addon['id'] ?? $addon['code'] ?? sha1(mb_strtolower($name))),
                'name_en' => $name,
                'name_bn' => $addon['name_bn'] ?? null,
                'price' => $addon['price'],
            ]);
        }
    }
}
