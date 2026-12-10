<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void { Schema::create('cart_items', function (Blueprint $table): void { $table->uuid('id')->primary(); $table->foreignUuid('cart_id')->constrained()->cascadeOnDelete(); $table->foreignUuid('product_id')->constrained()->restrictOnDelete(); $table->foreignUuid('product_variant_id')->nullable()->constrained()->restrictOnDelete(); $table->unsignedInteger('quantity'); $table->timestamps(); }); \Illuminate\Support\Facades\DB::statement('CREATE UNIQUE INDEX cart_item_identity_unique ON cart_items (cart_id, product_id, COALESCE(product_variant_id, \'00000000-0000-0000-0000-000000000000\'::uuid))'); \Illuminate\Support\Facades\DB::statement('ALTER TABLE cart_items ADD CONSTRAINT cart_items_positive_quantity CHECK (quantity > 0)'); }
    public function down(): void { Schema::dropIfExists('cart_items'); }
};
