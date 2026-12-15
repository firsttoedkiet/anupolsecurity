<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('accept_the_debts', function (Blueprint $table) {
            $table->unsignedBigInteger('guard_id')->nullable()->after('parent_id')->comment('รหัสเจ้าหน้าที่ สำหรับหักจากเงินเดือน');
        });
    }

    public function down()
    {
        Schema::table('accept_the_debts', function (Blueprint $table) {
            $table->dropColumn('guard_id');
        });
    }
};
