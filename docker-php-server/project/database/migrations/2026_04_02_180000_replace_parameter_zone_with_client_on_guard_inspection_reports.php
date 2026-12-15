<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guard_inspection_reports', function (Blueprint $table) {
            if (Schema::hasColumn('guard_inspection_reports', 'parameter_zone_id')) {
                $table->dropForeign(['parameter_zone_id']);
                $table->dropColumn('parameter_zone_id');
            }
        });

        Schema::table('guard_inspection_reports', function (Blueprint $table) {
            if (!Schema::hasColumn('guard_inspection_reports', 'client_id')) {
                $table->unsignedBigInteger('client_id')->nullable()->after('operations_officer_user_id');
                $table->foreign('client_id')->references('id')->on('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('guard_inspection_reports', function (Blueprint $table) {
            if (Schema::hasColumn('guard_inspection_reports', 'client_id')) {
                $table->dropForeign(['client_id']);
                $table->dropColumn('client_id');
            }
        });

        Schema::table('guard_inspection_reports', function (Blueprint $table) {
            if (!Schema::hasColumn('guard_inspection_reports', 'parameter_zone_id')) {
                $table->unsignedBigInteger('parameter_zone_id')->nullable()->after('operations_officer_user_id');
                $table->foreign('parameter_zone_id')->references('id')->on('parameter_zones')->nullOnDelete();
            }
        });
    }
};
