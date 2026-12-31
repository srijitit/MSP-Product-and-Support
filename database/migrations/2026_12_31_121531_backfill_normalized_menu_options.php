<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $seenKeys = [];
        $now = now();

        DB::table('menu_items')
            ->orderBy('id')
            ->chunkById(100, function ($menus) use (&$seenKeys, $now): void {
                foreach ($menus as $menu) {
                    $name = $menu->name_en ?: $menu->name;
                    $signature = implode('|', [
                        $menu->category_id,
                        mb_strtolower(trim($name)),
                        mb_strtolower(trim($menu->dietary_type)),
                        mb_strtolower(trim($menu->serving_size)),
                        $menu->serving_capacity ?? '',
                    ]);
                    $catalogKey = hash('sha256', $signature);

                    if (isset($seenKeys[$catalogKey])) {
                        $catalogKey = hash('sha256', $signature.'|legacy-'.$menu->id);
                    }

                    $seenKeys[$catalogKey] = true;

                    DB::table('menu_items')
                        ->where('id', $menu->id)
                        ->update([
                            'catalog_key' => $catalogKey,
                            'is_active' => (bool) $menu->is_visible && $menu->archived_at === null,
                        ]);

                    $variants = json_decode($menu->variants ?? '[]', true);
                    foreach (is_array($variants) ? $variants : [] as $variant) {
                        if (! is_array($variant)) {
                            continue;
                        }

                        $variantName = trim((string) ($variant['name_en'] ?? $variant['name'] ?? $variant['label'] ?? ''));
                        if ($variantName === '') {
                            continue;
                        }

                        $priceType = array_key_exists('price_adjustment', $variant) ? 'adjustment' : 'fixed';
                        $price = $variant['price_adjustment'] ?? $variant['price'] ?? $variant['variant_price'] ?? null;
                        if (! is_numeric($price) || (float) $price < 0) {
                            continue;
                        }

                        DB::table('item_variants')->insertOrIgnore([
                            'menu_item_id' => $menu->id,
                            'code' => substr((string) ($variant['id'] ?? $variant['code'] ?? hash('sha256', mb_strtolower($variantName))), 0, 100),
                            'name_en' => mb_substr($variantName, 0, 150),
                            'name_bn' => isset($variant['name_bn']) ? mb_substr((string) $variant['name_bn'], 0, 150) : null,
                            'price' => $price,
                            'price_type' => $priceType,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                    }

                    $addons = json_decode($menu->add_ons ?? '[]', true);
                    foreach (is_array($addons) ? $addons : [] as $addon) {
                        if (! is_array($addon)) {
                            continue;
                        }

                        $addonName = trim((string) ($addon['name_en'] ?? $addon['name'] ?? $addon['label'] ?? ''));
                        $price = $addon['price'] ?? $addon['additional_price'] ?? null;
                        if ($addonName === '' || ! is_numeric($price) || (float) $price < 0) {
                            continue;
                        }

                        DB::table('item_addons')->insertOrIgnore([
                            'menu_item_id' => $menu->id,
                            'code' => substr((string) ($addon['id'] ?? $addon['code'] ?? hash('sha256', mb_strtolower($addonName))), 0, 100),
                            'name_en' => mb_substr($addonName, 0, 150),
                            'name_bn' => isset($addon['name_bn']) ? mb_substr((string) $addon['name_bn'], 0, 150) : null,
                            'price' => $price,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                    }
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('item_addons')->delete();
        DB::table('item_variants')->delete();
        DB::table('menu_items')->update(['catalog_key' => null]);
    }
};
