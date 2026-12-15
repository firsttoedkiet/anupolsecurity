<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employer_meeting_reports', function (Blueprint $table) {
            $table->string('employer_signature', 500)->nullable()->after('signed_attachment');
            $table->string('contractor_signature', 500)->nullable()->after('employer_signature');
        });
    }

    public function down(): void
    {
        Schema::table('employer_meeting_reports', function (Blueprint $table) {
            $table->dropColumn(['employer_signature', 'contractor_signature']);
        });
    }
};
