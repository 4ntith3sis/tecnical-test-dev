<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void { Schema::create('product_variants', function (Blueprint $table): void { $table->uuid('id')->primary(); $table->foreignUuid('product_id')->constrained()->cascadeOnDelete(); $table->string('name'); $table->string('sku')->unique(); $table->jsonb('attributes')->nullable(); $table->decimal('price', 12, 2)->nullable(); $table->boolean('is_active')->default(true); $table->timestamps(); $table->index(['product_id', 'is_active']); }); }
    public function down(): void { Schema::dropIfExists('product_variants'); }
};
