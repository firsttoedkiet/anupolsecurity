<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('daily_incident_reports', function (Blueprint $table) {
            $table->string('team_leader_signature', 500)->nullable()->after('signed_attachment');
            $table->string('employer_manager_signature', 500)->nullable()->after('team_leader_signature');
            $table->string('duty_sender_signature', 500)->nullable()->after('employer_manager_signature');
            $table->string('duty_receiver_signature', 500)->nullable()->after('duty_sender_signature');
        });
    }

    public function down(): void
    {
        Schema::table('daily_incident_reports', function (Blueprint $table) {
            $table->dropColumn([
                'team_leader_signature',
                'employer_manager_signature',
                'duty_sender_signature',
                'duty_receiver_signature',
            ]);
        });
    }
};
