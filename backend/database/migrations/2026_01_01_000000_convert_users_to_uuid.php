<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('users') || Schema::getColumnType('users', 'id') === 'uuid') { return; }
        if (DB::table('users')->exists()) { throw new RuntimeException('Existing user data is present; UUID primary key conversion requires a reviewed data migration. No data was changed.'); }
        if (Schema::hasTable('personal_access_tokens') && Schema::getColumnType('personal_access_tokens', 'tokenable_id') !== 'uuid') {
            if (DB::table('personal_access_tokens')->exists()) { throw new RuntimeException('Existing personal access tokens prevent safe UUID conversion; no token data was changed.'); }
            DB::statement('DROP INDEX IF EXISTS personal_access_tokens_tokenable_type_tokenable_id_index');
            DB::statement('ALTER TABLE personal_access_tokens ALTER COLUMN tokenable_id TYPE uuid USING tokenable_id::text::uuid');
            DB::statement('CREATE INDEX personal_access_tokens_tokenable_type_tokenable_id_index ON personal_access_tokens (tokenable_type, tokenable_id)');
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
