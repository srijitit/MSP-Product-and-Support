<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE menus DROP CONSTRAINT IF EXISTS menus_dietary_type_check');
            DB::statement('ALTER TABLE menus ALTER COLUMN dietary_type TYPE varchar(255)');
        } else {
            Schema::table('menus', function (Blueprint $table) {
                $table->string('dietary_type')->default('veg')->change();
            });
        }

        Schema::table('menus', function (Blueprint $table) {
            $table->json('variants')->nullable();
            $table->json('add_ons')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->index('category_id');
            $table->index('dietary_type');
            $table->index('archived_at');
        });
    }

    public function down(): void
    {
        Schema::table('menus', function (Blueprint $table) {
            $table->dropIndex(['category_id']);
            $table->dropIndex(['dietary_type']);
            $table->dropIndex(['archived_at']);
            $table->dropColumn(['variants', 'add_ons', 'archived_at']);
        });

        DB::table('menus')
            ->where('dietary_type', 'both')
            ->update(['dietary_type' => 'veg']);

        if (DB::getDriverName() === 'pgsql') {
            DB::statement(
                "ALTER TABLE menus ADD CONSTRAINT menus_dietary_type_check CHECK (dietary_type IN ('veg', 'non_veg'))"
            );
        } else {
            Schema::table('menus', function (Blueprint $table) {
                $table->enum('dietary_type', ['veg', 'non_veg'])->default('veg')->change();
            });
        }
    }
};
