<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void { Schema::create('orders', function (Blueprint $table): void {
        $table->uuid('id')->primary(); $table->string('order_number')->unique(); $table->string('tracking_token_hash', 64)->unique();
        $table->string('customer_name'); $table->string('customer_email'); $table->string('customer_phone', 40);
        $table->text('shipping_address'); $table->string('shipping_subdistrict')->nullable(); $table->string('shipping_city'); $table->string('shipping_province'); $table->string('shipping_postal_code', 20);
        $table->string('order_status')->default('pending_payment')->index(); $table->decimal('subtotal', 12, 2); $table->decimal('shipping_cost', 12, 2)->default(0); $table->decimal('grand_total', 12, 2);
        $table->timestamp('expires_at')->nullable()->index(); $table->timestamp('paid_at')->nullable(); $table->timestamp('cancelled_at')->nullable(); $table->timestamps(); $table->index(['customer_email', 'created_at']);
    }); \Illuminate\Support\Facades\DB::statement("ALTER TABLE orders ADD CONSTRAINT orders_status_check CHECK (order_status IN ('pending_payment', 'processing', 'shipped', 'completed', 'cancelled'))"); \Illuminate\Support\Facades\DB::statement('ALTER TABLE orders ADD CONSTRAINT orders_nonnegative_totals CHECK (subtotal >= 0 AND shipping_cost >= 0 AND grand_total >= 0)'); }
    public function down(): void { Schema::dropIfExists('orders'); }
};
