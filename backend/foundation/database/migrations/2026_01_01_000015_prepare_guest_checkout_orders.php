<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->text('tracking_token_ciphertext')->nullable();
        });

        Schema::table('order_items', function (Blueprint $table): void {
            $table->string('product_slug')->nullable();
            $table->text('product_image')->nullable();
        });

        Schema::table('order_status_histories', function (Blueprint $table): void {
            $table->foreignUuid('changed_by')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->string('payment_method')->nullable()->change();
            $table->timestamp('expires_at')->nullable()->change();
        });
        DB::statement('ALTER TABLE payments DROP CONSTRAINT payments_method_check');
        DB::statement("ALTER TABLE payments ADD CONSTRAINT payments_method_check CHECK (payment_method IS NULL OR payment_method IN ('bank_transfer', 'e_wallet', 'virtual_account'))");
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table): void {
            $table->dropColumn(['product_slug', 'product_image']);
        });

        Schema::table('order_status_histories', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('changed_by');
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->string('payment_method')->nullable(false)->change();
            $table->timestamp('expires_at')->nullable(false)->change();
        });
        DB::statement('ALTER TABLE payments DROP CONSTRAINT payments_method_check');
        DB::statement("ALTER TABLE payments ADD CONSTRAINT payments_method_check CHECK (payment_method IN ('bank_transfer', 'e_wallet', 'virtual_account'))");

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropUnique(['idempotency_key']);
            $table->dropColumn(['idempotency_key','tracking_token_ciphertext']);
        });
    }
};
