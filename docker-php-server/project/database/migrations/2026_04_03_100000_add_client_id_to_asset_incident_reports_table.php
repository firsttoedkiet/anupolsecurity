<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('asset_incident_reports', function (Blueprint $table) {
            if (!Schema::hasColumn('asset_incident_reports', 'client_id')) {
                $table->unsignedBigInteger('client_id')->nullable()->after('parent_id');
                $table->foreign('client_id')->references('id')->on('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('asset_incident_reports', function (Blueprint $table) {
            if (Schema::hasColumn('asset_incident_reports', 'client_id')) {
                $table->dropForeign(['client_id']);
                $table->dropColumn('client_id');
            }
        });
    }
};
