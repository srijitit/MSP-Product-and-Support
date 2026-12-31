<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('menu_items', function (Blueprint $table): void {
            $table->dropColumn(['variants', 'add_ons']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('menu_items', function (Blueprint $table): void {
            $table->json('variants')->nullable();
            $table->json('add_ons')->nullable();
        });

        DB::table('menu_items')->orderBy('id')->chunkById(100, function ($menus): void {
            foreach ($menus as $menu) {
                $variants = DB::table('item_variants')
                    ->where('menu_item_id', $menu->id)
                    ->orderBy('id')
                    ->get()
                    ->map(function (object $variant): array {
                        $row = [
                            'id' => $variant->code,
                            'name' => $variant->name_en,
                            'price' => $variant->price,
                        ];

                        if ($variant->name_bn !== null) {
                            $row['name_bn'] = $variant->name_bn;
                        }

                        if ($variant->price_type === 'adjustment') {
                            $row['price_adjustment'] = $variant->price;
                            unset($row['price']);
                        }

                        return $row;
                    })
                    ->all();

                $addons = DB::table('item_addons')
                    ->where('menu_item_id', $menu->id)
                    ->orderBy('id')
                    ->get()
                    ->map(function (object $addon): array {
                        $row = [
                            'id' => $addon->code,
                            'name' => $addon->name_en,
                            'price' => $addon->price,
                        ];

                        if ($addon->name_bn !== null) {
                            $row['name_bn'] = $addon->name_bn;
                        }

                        return $row;
                    })
                    ->all();

                DB::table('menu_items')
                    ->where('id', $menu->id)
                    ->update([
                        'variants' => json_encode($variants, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                        'add_ons' => json_encode($addons, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                    ]);
            }
        });
    }
};
