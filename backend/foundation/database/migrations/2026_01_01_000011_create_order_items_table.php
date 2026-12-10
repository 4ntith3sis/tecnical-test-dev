<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void { Schema::create('order_items', function (Blueprint $table): void { $table->uuid('id')->primary(); $table->foreignUuid('order_id')->constrained()->cascadeOnDelete(); $table->foreignUuid('product_id')->nullable()->constrained()->nullOnDelete(); $table->foreignUuid('product_variant_id')->nullable()->constrained()->nullOnDelete(); $table->string('product_name'); $table->string('sku'); $table->decimal('unit_price', 12, 2); $table->unsignedInteger('quantity'); $table->decimal('subtotal', 12, 2); $table->timestamps(); }); DB::statement('ALTER TABLE order_items ADD CONSTRAINT order_items_positive_values CHECK (quantity > 0 AND unit_price >= 0 AND subtotal >= 0)'); }
    public function down(): void { Schema::dropIfExists('order_items'); }
};
