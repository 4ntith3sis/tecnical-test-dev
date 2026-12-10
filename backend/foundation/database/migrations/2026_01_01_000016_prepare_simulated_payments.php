<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::statement("CREATE UNIQUE INDEX inventory_movements_payment_deduction_unique ON inventory_movements (reference_type, reference_id) WHERE reference_type = 'payment' AND reason = 'payment' AND reference_id IS NOT NULL");
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS inventory_movements_payment_deduction_unique');
    }
};
