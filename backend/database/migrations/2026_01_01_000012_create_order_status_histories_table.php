<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void { Schema::create('order_status_histories', function (Blueprint $table): void { $table->uuid('id')->primary(); $table->foreignUuid('order_id')->constrained()->cascadeOnDelete(); $table->string('status'); $table->text('note')->nullable(); $table->timestamp('created_at')->useCurrent(); $table->index(['order_id', 'created_at']); }); }
    public function down(): void { Schema::dropIfExists('order_status_histories'); }
};
