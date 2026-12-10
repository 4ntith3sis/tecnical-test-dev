<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('users') || Schema::getColumnType('users', 'id') === 'uuid') { return; }
        if (DB::table('users')->exists()) {
            throw new RuntimeException('Cannot convert non-empty users table automatically; preserve data and plan a reviewed UUID migration.');
        }
        DB::statement('ALTER TABLE users ALTER COLUMN id DROP DEFAULT');
        DB::statement("ALTER TABLE users ALTER COLUMN id TYPE uuid USING ('00000000-0000-4000-8000-' || lpad(id::text, 12, '0'))::uuid");
    }

    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::getColumnType('users', 'id') === 'uuid' && ! DB::table('users')->exists()) {
            Schema::table('users', function (Blueprint $table): void { $table->dropPrimary(); });
            Schema::table('users', function (Blueprint $table): void { $table->bigInteger('id')->change(); });
            Schema::table('users', function (Blueprint $table): void { $table->primary('id'); });
        }
    }
};
