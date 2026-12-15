<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('satisfaction_assessments', function (Blueprint $table) {
            $table->string('signed_attachment')->nullable()->after('improvement_details');
        });
    }

    public function down()
    {
        Schema::table('satisfaction_assessments', function (Blueprint $table) {
            $table->dropColumn('signed_attachment');
        });
    }
};
