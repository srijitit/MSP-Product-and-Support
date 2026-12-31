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
        Schema::rename('menus', 'menu_items');

        Schema::table('menu_items', function (Blueprint $table): void {
            $table->boolean('is_active')->default(true);
            $table->decimal('gst_rate', 5, 2)->default(0);
            $table->string('catalog_key', 64)->nullable()->unique();
        });

        Schema::create('item_variants', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('menu_item_id')->constrained('menu_items')->cascadeOnDelete();
            $table->string('code', 100);
            $table->string('name_en', 150);
            $table->string('name_bn', 150)->nullable();
            $table->decimal('price', 10, 2);
            $table->string('price_type', 20)->default('fixed');
            $table->timestamps();
            $table->unique(['menu_item_id', 'code']);
        });

        Schema::create('item_addons', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('menu_item_id')->constrained('menu_items')->cascadeOnDelete();
            $table->string('code', 100);
            $table->string('name_en', 150);
            $table->string('name_bn', 150)->nullable();
            $table->decimal('price', 10, 2);
            $table->timestamps();
            $table->unique(['menu_item_id', 'code']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('item_addons');
        Schema::dropIfExists('item_variants');

        DB::table('menu_items')->update([
            'is_visible' => DB::raw('is_active'),
        ]);

        Schema::table('menu_items', function (Blueprint $table): void {
            $table->dropUnique(['catalog_key']);
            $table->dropColumn(['is_active', 'gst_rate', 'catalog_key']);
        });

        Schema::rename('menu_items', 'menus');
    }
};
