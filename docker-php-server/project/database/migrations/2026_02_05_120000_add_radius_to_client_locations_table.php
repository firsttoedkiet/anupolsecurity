<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('client_locations', function (Blueprint $table) {
            $table->unsignedInteger('radius')->nullable()->comment('Radius in meters for check-in validation');
        });
    }

    public function down()
    {
        Schema::table('client_locations', function (Blueprint $table) {
            $table->dropColumn('radius');
        });
    }
};
