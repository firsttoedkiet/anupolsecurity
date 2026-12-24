<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('quotations')) {
            Schema::table('quotations', function (Blueprint $table) {
                if (!Schema::hasColumn('quotations', 'mk_manager_note')) {
                    $table->text('mk_manager_note')->nullable()->after('approval_status');
                }
                if (!Schema::hasColumn('quotations', 'mk_manager_reviewed_by')) {
                    $table->unsignedBigInteger('mk_manager_reviewed_by')->nullable()->after('mk_manager_note');
                }
                if (!Schema::hasColumn('quotations', 'mk_manager_reviewed_at')) {
                    $table->timestamp('mk_manager_reviewed_at')->nullable()->after('mk_manager_reviewed_by');
                }
            });
        }

        if (Schema::hasTable('security_employment_contracts')) {
            Schema::table('security_employment_contracts', function (Blueprint $table) {
                if (!Schema::hasColumn('security_employment_contracts', 'mk_manager_note')) {
                    $table->text('mk_manager_note')->nullable()->after('executive_approval_status');
                }
                if (!Schema::hasColumn('security_employment_contracts', 'mk_manager_reviewed_by')) {
                    $table->unsignedBigInteger('mk_manager_reviewed_by')->nullable()->after('mk_manager_note');
                }
                if (!Schema::hasColumn('security_employment_contracts', 'mk_manager_reviewed_at')) {
                    $table->timestamp('mk_manager_reviewed_at')->nullable()->after('mk_manager_reviewed_by');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('quotations')) {
            Schema::table('quotations', function (Blueprint $table) {
                foreach (['mk_manager_reviewed_at', 'mk_manager_reviewed_by', 'mk_manager_note'] as $col) {
                    if (Schema::hasColumn('quotations', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('security_employment_contracts')) {
            Schema::table('security_employment_contracts', function (Blueprint $table) {
                foreach (['mk_manager_reviewed_at', 'mk_manager_reviewed_by', 'mk_manager_note'] as $col) {
                    if (Schema::hasColumn('security_employment_contracts', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
