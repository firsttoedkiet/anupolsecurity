<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('notice_boards', function (Blueprint $table) {
            $table->string('type')->default('announcement')->after('title');
        });
    }

    public function down()
    {
        Schema::table('notice_boards', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }
};
