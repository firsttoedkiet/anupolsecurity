<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('withdraw_money_report_signatures', function (Blueprint $table) {
            $table->string('report_type', 20)->default('default')->after('parent_id');
        });
    }

    public function down()
    {
        Schema::table('withdraw_money_report_signatures', function (Blueprint $table) {
            $table->dropColumn('report_type');
        });
    }
};
