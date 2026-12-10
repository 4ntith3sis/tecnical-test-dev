<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void { Schema::create('payment_attempts', function (Blueprint $table): void { $table->uuid('id')->primary(); $table->foreignUuid('payment_id')->constrained()->cascadeOnDelete(); $table->string('transaction_reference')->unique(); $table->string('status')->default('pending'); $table->jsonb('metadata')->nullable(); $table->timestamp('attempted_at')->useCurrent(); $table->timestamps(); $table->index(['payment_id', 'attempted_at']); }); }
    public function down(): void { Schema::dropIfExists('payment_attempts'); }
};
