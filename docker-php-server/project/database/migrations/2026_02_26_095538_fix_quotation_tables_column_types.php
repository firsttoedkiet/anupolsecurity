<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();
        if ($driver === 'mysql' || $driver === 'mariadb') {
            DB::statement('ALTER TABLE quotations MODIFY client_id BIGINT UNSIGNED NOT NULL');
            DB::statement('ALTER TABLE quotations MODIFY parent_id BIGINT UNSIGNED NULL');
        }
    }

    public function down(): void
    {
        $driver = DB::getDriverName();
        if ($driver === 'mysql' || $driver === 'mariadb') {
            DB::statement('ALTER TABLE quotations MODIFY client_id INT NOT NULL');
            DB::statement('ALTER TABLE quotations MODIFY parent_id INT NULL');
        }
    }
};
