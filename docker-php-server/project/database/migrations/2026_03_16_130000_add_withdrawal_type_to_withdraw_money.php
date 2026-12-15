<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('withdraw_money', function (Blueprint $table) {
            $table->string('withdrawal_type', 20)->default('normal')->after('parent_id')->comment('normal|cash');
        });
    }

    public function down()
    {
        Schema::table('withdraw_money', function (Blueprint $table) {
            $table->dropColumn('withdrawal_type');
        });
    }
};
