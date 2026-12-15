<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('attendance_report_signatures', function (Blueprint $table) {
            $table->date('inspection_date')->nullable()->after('id');
            $table->string('original_filename')->nullable()->after('signed_attachment');
        });
    }

    public function down()
    {
        Schema::table('attendance_report_signatures', function (Blueprint $table) {
            $table->dropColumn(['inspection_date', 'original_filename']);
        });
    }
};
