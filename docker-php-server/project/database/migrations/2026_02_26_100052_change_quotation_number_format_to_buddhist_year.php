<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();
        if ($driver === 'mysql' || $driver === 'mariadb') {
            DB::statement('ALTER TABLE quotations MODIFY quotation_prefix_id VARCHAR(20) NOT NULL DEFAULT ""');
            DB::statement("UPDATE quotations SET quotation_prefix_id = CONCAT(YEAR(COALESCE(quotation_date, created_at)) + 543, '/', LPAD(quotation_prefix_id, 5, '0')) WHERE quotation_prefix_id REGEXP '^[0-9]+$' AND quotation_prefix_id NOT LIKE '%/%'");
        }
    }

    public function down(): void
    {
        $driver = DB::getDriverName();
        if ($driver === 'mysql' || $driver === 'mariadb') {
            DB::statement('ALTER TABLE quotations MODIFY quotation_prefix_id BIGINT UNSIGNED NOT NULL DEFAULT 0');
        }
    }
};
