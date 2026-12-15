<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('general_settings', function (Blueprint $table) {
            $table->unsignedSmallInteger('check_spot_max_minutes')->default(30)->after('shift_night_absent_end')
                ->comment('ระยะเวลาสูงสุด (นาที) ระหว่าง Check Spot จุดหนึ่งไปอีกจุดหนึ่ง');
        });
    }

    public function down()
    {
        Schema::table('general_settings', function (Blueprint $table) {
            $table->dropColumn('check_spot_max_minutes');
        });
    }
};
