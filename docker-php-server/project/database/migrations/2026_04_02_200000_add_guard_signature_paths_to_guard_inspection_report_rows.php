<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guard_inspection_report_rows', function (Blueprint $table) {
            if (!Schema::hasColumn('guard_inspection_report_rows', 'guard_signature_paths')) {
                $table->json('guard_signature_paths')->nullable()->after('guard_names');
            }
        });
    }

    public function down(): void
    {
        Schema::table('guard_inspection_report_rows', function (Blueprint $table) {
            if (Schema::hasColumn('guard_inspection_report_rows', 'guard_signature_paths')) {
                $table->dropColumn('guard_signature_paths');
            }
        });
    }
};
