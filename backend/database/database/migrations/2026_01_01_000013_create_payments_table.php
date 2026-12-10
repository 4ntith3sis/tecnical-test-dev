<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void { Schema::create('payments', function (Blueprint $table): void { $table->uuid('id')->primary(); $table->foreignUuid('order_id')->constrained()->restrictOnDelete(); $table->string('transaction_reference')->unique(); $table->string('payment_method'); $table->decimal('amount', 12, 2); $table->string('payment_status')->default('pending')->index(); $table->timestamp('expires_at')->index(); $table->timestamp('paid_at')->nullable(); $table->string('idempotency_key')->nullable()->unique(); $table->timestamps(); $table->index(['order_id', 'payment_status']); }); DB::statement("ALTER TABLE payments ADD CONSTRAINT payments_method_check CHECK (payment_method IN ('bank_transfer', 'e_wallet', 'virtual_account'))"); DB::statement("ALTER TABLE payments ADD CONSTRAINT payments_status_check CHECK (payment_status IN ('pending', 'paid', 'expired', 'failed'))"); DB::statement("ALTER TABLE payments ADD CONSTRAINT payments_nonnegative_amount CHECK (amount >= 0)"); }
    public function down(): void { Schema::dropIfExists('payments'); }
};
