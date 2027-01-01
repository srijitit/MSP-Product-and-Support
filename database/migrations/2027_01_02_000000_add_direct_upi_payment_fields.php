<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('store_settings', function (Blueprint $table): void {
            $table->string('merchant_upi_id', 100)->nullable();
            $table->string('merchant_payee_name', 100)->nullable();
            $table->boolean('upi_enabled')->default(false);
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->string('payment_status', 40)->default('not_required');
            $table->string('idempotency_key', 36)->nullable()->unique();
            $table->string('request_fingerprint', 64)->nullable();
            $table->string('payment_confirmation_token_hash', 64)->nullable();
            $table->string('utr', 12)->nullable();
            $table->timestamp('payment_claimed_at')->nullable();
            $table->timestamp('payment_verified_at')->nullable();
            $table->foreignId('payment_verified_by_admin_id')
                ->nullable()
                ->constrained('admins')
                ->restrictOnDelete();
            $table->decimal('delivery_fee', 10, 2)->default(0);
            $table->text('upi_payment_uri')->nullable();
        });

        Schema::table('order_items', function (Blueprint $table): void {
            $table->json('customizations')->nullable();
            $table->text('special_instructions')->nullable();
        });

        Schema::create('order_payment_audits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('admins')->restrictOnDelete();
            $table->string('event', 40);
            $table->string('utr', 12)->nullable();
            $table->timestamp('occurred_at');
            $table->index(['order_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_payment_audits');

        Schema::table('order_items', function (Blueprint $table): void {
            $table->dropColumn(['customizations', 'special_instructions']);
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('payment_verified_by_admin_id');
            $table->dropUnique(['idempotency_key']);
            $table->dropColumn([
                'payment_status',
                'idempotency_key',
                'request_fingerprint',
                'payment_confirmation_token_hash',
                'utr',
                'payment_claimed_at',
                'payment_verified_at',
                'delivery_fee',
                'upi_payment_uri',
            ]);
        });

        Schema::table('store_settings', function (Blueprint $table): void {
            $table->dropColumn(['merchant_upi_id', 'merchant_payee_name', 'upi_enabled']);
        });
    }
};
