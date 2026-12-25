<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::statement('ALTER TABLE leaves MODIFY total_days DECIMAL(12,1) UNSIGNED NULL');
    }

    public function down(): void
    {
        if (DB::table('leaves')->whereRaw('total_days <> FLOOR(total_days)')->exists()) {
            throw new RuntimeException('Cannot discard fractional leave records.');
        }
        DB::statement('ALTER TABLE leaves MODIFY total_days INT UNSIGNED NULL');
    }
};
