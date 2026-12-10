<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('inventory', function (Blueprint $table): void { $table->uuid('id')->primary(); $table->foreignUuid('product_id')->nullable()->unique()->constrained()->cascadeOnDelete(); $table->foreignUuid('product_variant_id')->nullable()->unique()->constrained()->cascadeOnDelete(); $table->unsignedInteger('quantity')->default(0); $table->timestamps(); });
        DB::statement('ALTER TABLE inventory ADD CONSTRAINT inventory_one_stock_source CHECK ((product_id IS NOT NULL AND product_variant_id IS NULL) OR (product_id IS NULL AND product_variant_id IS NOT NULL))');
        Schema::create('inventory_movements', function (Blueprint $table): void { $table->uuid('id')->primary(); $table->foreignUuid('product_id')->nullable()->constrained()->nullOnDelete(); $table->foreignUuid('product_variant_id')->nullable()->constrained()->nullOnDelete(); $table->integer('quantity_change'); $table->string('reason'); $table->string('reference_type')->nullable(); $table->uuid('reference_id')->nullable(); $table->timestamp('occurred_at')->useCurrent(); });
        DB::statement('ALTER TABLE inventory_movements ADD CONSTRAINT inventory_movements_one_source CHECK ((product_id IS NOT NULL AND product_variant_id IS NULL) OR (product_id IS NULL AND product_variant_id IS NOT NULL))');
    }
    public function down(): void { Schema::dropIfExists('inventory_movements'); Schema::dropIfExists('inventory'); }
};
