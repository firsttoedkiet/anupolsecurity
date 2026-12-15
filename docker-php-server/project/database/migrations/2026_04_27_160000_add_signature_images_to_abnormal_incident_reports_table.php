<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('abnormal_incident_reports', function (Blueprint $table) {
            $table->string('reporter_signature', 500)->nullable()->after('future_action');
            $table->string('supervisor_signature', 500)->nullable()->after('reporter_signature');
            $table->string('security_admin_signature', 500)->nullable()->after('supervisor_signature');
            $table->string('management_signature', 500)->nullable()->after('security_admin_signature');
        });
    }

    public function down(): void
    {
        Schema::table('abnormal_incident_reports', function (Blueprint $table) {
            $table->dropColumn([
                'reporter_signature',
                'supervisor_signature',
                'security_admin_signature',
                'management_signature',
            ]);
        });
    }
};
