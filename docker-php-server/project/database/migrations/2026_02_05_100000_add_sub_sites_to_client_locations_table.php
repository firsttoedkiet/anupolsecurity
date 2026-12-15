<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('client_locations', function (Blueprint $table) {
            $table->json('sub_sites')->nullable()->after('longitude');
        });
    }

    public function down()
    {
        Schema::table('client_locations', function (Blueprint $table) {
            $table->dropColumn('sub_sites');
        });
    }
};
