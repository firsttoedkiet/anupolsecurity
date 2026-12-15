<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('employer_meeting_reports', function (Blueprint $table) {
            $table->dropColumn(['employer_signature_name', 'contractor_signature_name']);
        });
    }

    public function down()
    {
        Schema::table('employer_meeting_reports', function (Blueprint $table) {
            $table->string('employer_signature_name')->nullable();
            $table->string('contractor_signature_name')->nullable();
        });
    }
};
