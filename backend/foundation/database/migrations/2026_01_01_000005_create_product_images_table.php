<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void { Schema::create('product_images', function (Blueprint $table): void { $table->uuid('id')->primary(); $table->foreignUuid('product_id')->constrained()->cascadeOnDelete(); $table->string('image_path'); $table->string('alt_text')->nullable(); $table->unsignedSmallInteger('sort_order')->default(0); $table->timestamps(); $table->index(['product_id', 'sort_order']); }); }
    public function down(): void { Schema::dropIfExists('product_images'); }
};
