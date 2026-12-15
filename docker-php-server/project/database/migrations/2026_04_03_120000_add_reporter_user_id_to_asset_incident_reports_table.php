<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('asset_incident_reports', function (Blueprint $table) {
            if (!Schema::hasColumn('asset_incident_reports', 'reporter_user_id')) {
                $table->unsignedBigInteger('reporter_user_id')->nullable()->after('preliminary_summary');
                $table->foreign('reporter_user_id')->references('id')->on('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('asset_incident_reports', function (Blueprint $table) {
            if (Schema::hasColumn('asset_incident_reports', 'reporter_user_id')) {
                $table->dropForeign(['reporter_user_id']);
                $table->dropColumn('reporter_user_id');
            }
        });
    }
};
