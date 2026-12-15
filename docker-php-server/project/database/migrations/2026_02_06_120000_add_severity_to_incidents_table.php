<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('incidents', function (Blueprint $table) {
            $table->string('severity')->default('general')->after('conversion_with_person');
            $table->text('incident_location')->nullable()->change();
        });
    }

    public function down()
    {
        Schema::table('incidents', function (Blueprint $table) {
            $table->dropColumn('severity');
            $table->string('incident_location')->nullable()->change();
        });
    }
};
