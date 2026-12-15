<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guard_inspection_report_rows', function (Blueprint $table) {
            if (!Schema::hasColumn('guard_inspection_report_rows', 'attachment_path')) {
                $table->string('attachment_path', 500)->nullable()->after('guard_signature_paths');
            }
        });
    }

    public function down(): void
    {
        Schema::table('guard_inspection_report_rows', function (Blueprint $table) {
            if (Schema::hasColumn('guard_inspection_report_rows', 'attachment_path')) {
                $table->dropColumn('attachment_path');
            }
        });
    }
};
