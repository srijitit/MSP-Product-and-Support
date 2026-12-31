<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('store_settings', function (Blueprint $table): void {
            $table->string('whatsapp_number', 16)->nullable();
            $table->text('whatsapp_support_greeting')->nullable();
            $table->text('whatsapp_order_greeting')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('store_settings', function (Blueprint $table): void {
            $table->dropColumn([
                'whatsapp_number',
                'whatsapp_support_greeting',
                'whatsapp_order_greeting',
            ]);
        });
    }
};
