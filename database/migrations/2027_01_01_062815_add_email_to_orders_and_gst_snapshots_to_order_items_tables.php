<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->string('customer_email', 254)->nullable()->after('customer_name');
        });

        Schema::table('order_items', function (Blueprint $table): void {
            $table->boolean('gst_applicable')->nullable();
            $table->decimal('gst_rate', 5, 2)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table): void {
            $table->dropColumn(['gst_applicable', 'gst_rate']);
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn('customer_email');
        });
    }
};
