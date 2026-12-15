<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        $driver = DB::getDriverName();
        if ($driver === 'mysql') {
            DB::statement('ALTER TABLE withdraw_money_report_signatures MODIFY signed_attachment VARCHAR(255) NULL');
        } elseif ($driver === 'pgsql') {
            DB::statement('ALTER TABLE withdraw_money_report_signatures ALTER COLUMN signed_attachment DROP NOT NULL');
        }
    }

    public function down()
    {
        $driver = DB::getDriverName();
        if ($driver === 'mysql') {
            DB::statement('ALTER TABLE withdraw_money_report_signatures MODIFY signed_attachment VARCHAR(255) NOT NULL');
        } elseif ($driver === 'pgsql') {
            DB::statement('ALTER TABLE withdraw_money_report_signatures ALTER COLUMN signed_attachment SET NOT NULL');
        }
    }
};
