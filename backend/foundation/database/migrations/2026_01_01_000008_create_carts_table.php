<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void { Schema::create('carts', function (Blueprint $table): void { $table->uuid('id')->primary(); $table->string('guest_token_hash', 64)->unique(); $table->timestamp('expires_at')->index(); $table->timestamps(); }); }
    public function down(): void { Schema::dropIfExists('carts'); }
};
