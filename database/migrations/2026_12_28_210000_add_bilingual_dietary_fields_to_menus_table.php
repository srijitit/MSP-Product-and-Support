<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menus', function (Blueprint $table) {
            $table->string('name_en')->nullable()->after('name');
            $table->string('name_bn')->nullable()->after('name_en');
            $table->text('description_bn')->nullable()->after('description');
            $table->enum('dietary_type', ['veg', 'non_veg'])->default('veg')->after('description_bn');
            $table->boolean('gst_applicable')->default(false)->after('dietary_type');
            $table->json('customizations')->nullable()->after('gst_applicable');
            $table->enum('serving_size', ['single_plate', 'family_pack', 'per_item'])
                ->default('per_item')
                ->after('customizations');
            $table->unsignedInteger('serving_capacity')->nullable()->after('serving_size');
        });

        DB::table('menus')->orderBy('id')->get()->each(function (object $menu): void {
            DB::table('menus')
                ->where('id', $menu->id)
                ->update([
                    'name_en' => $menu->name,
                    'name_bn' => $menu->name,
                ]);
        });
    }

    public function down(): void
    {
        Schema::table('menus', function (Blueprint $table) {
            $table->dropColumn([
                'name_en',
                'name_bn',
                'description_bn',
                'dietary_type',
                'gst_applicable',
                'customizations',
                'serving_size',
                'serving_capacity',
            ]);
        });
    }
};
