<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('site_survey_infos')) {
            Schema::table('site_survey_infos', function (Blueprint $table) {
                if (!Schema::hasColumn('site_survey_infos', 'survey_no')) {
                    $table->string('survey_no', 50)->nullable()->after('id');
                }
                if (!Schema::hasColumn('site_survey_infos', 'website_quote_request_id')) {
                    $table->unsignedBigInteger('website_quote_request_id')->nullable()->after('client_location_id');
                    $table->index('website_quote_request_id', 'site_survey_infos_wqr_id_idx');
                }
                if (!Schema::hasColumn('site_survey_infos', 'quotation_id')) {
                    $table->unsignedBigInteger('quotation_id')->nullable()->after('website_quote_request_id');
                    $table->index('quotation_id', 'site_survey_infos_quotation_id_idx');
                }
                if (!Schema::hasColumn('site_survey_infos', 'status')) {
                    $table->string('status', 30)->default('requested')->after('quotation_id');
                }
                if (!Schema::hasColumn('site_survey_infos', 'requested_by')) {
                    $table->unsignedBigInteger('requested_by')->nullable()->after('status');
                }
                if (!Schema::hasColumn('site_survey_infos', 'assigned_to')) {
                    $table->unsignedBigInteger('assigned_to')->nullable()->after('requested_by');
                }
                if (!Schema::hasColumn('site_survey_infos', 'appointment_at')) {
                    $table->dateTime('appointment_at')->nullable()->after('assigned_to');
                }
                if (!Schema::hasColumn('site_survey_infos', 'guard_headcount')) {
                    $table->unsignedInteger('guard_headcount')->nullable()->after('appointment_at');
                }
                if (!Schema::hasColumn('site_survey_infos', 'shift_info')) {
                    $table->string('shift_info', 255)->nullable()->after('guard_headcount');
                }
                if (!Schema::hasColumn('site_survey_infos', 'equipment_notes')) {
                    $table->text('equipment_notes')->nullable()->after('shift_info');
                }
                if (!Schema::hasColumn('site_survey_infos', 'survey_result_notes')) {
                    $table->text('survey_result_notes')->nullable()->after('equipment_notes');
                }
                if (!Schema::hasColumn('site_survey_infos', 'surveyed_at')) {
                    $table->dateTime('surveyed_at')->nullable()->after('survey_result_notes');
                }
            });
        }

        if (Schema::hasTable('personnel_requests')) {
            Schema::table('personnel_requests', function (Blueprint $table) {
                if (!Schema::hasColumn('personnel_requests', 'security_employment_contract_id')) {
                    $table->unsignedBigInteger('security_employment_contract_id')->nullable()->after('client_location_id');
                    $table->index('security_employment_contract_id', 'personnel_requests_sec_contract_id_idx');
                }
                if (!Schema::hasColumn('personnel_requests', 'site_survey_info_id')) {
                    $table->unsignedBigInteger('site_survey_info_id')->nullable()->after('security_employment_contract_id');
                }
                if (!Schema::hasColumn('personnel_requests', 'shift_info')) {
                    $table->string('shift_info', 255)->nullable()->after('site_survey_info_id');
                }
                if (!Schema::hasColumn('personnel_requests', 'wage_rate')) {
                    $table->decimal('wage_rate', 12, 2)->nullable()->after('shift_info');
                }
                if (!Schema::hasColumn('personnel_requests', 'status')) {
                    $table->string('status', 30)->default('draft')->after('wage_rate');
                }
            });
        }

        if (Schema::hasTable('quotations')) {
            Schema::table('quotations', function (Blueprint $table) {
                if (!Schema::hasColumn('quotations', 'site_survey_info_id')) {
                    $table->unsignedBigInteger('site_survey_info_id')->nullable()->after('client_id');
                    $table->index('site_survey_info_id', 'quotations_site_survey_info_id_idx');
                }
            });
        }

        if (Schema::hasTable('client_locations')) {
            Schema::table('client_locations', function (Blueprint $table) {
                if (!Schema::hasColumn('client_locations', 'handoff_status')) {
                    $table->string('handoff_status', 30)->nullable()->after('sub_sites');
                }
                if (!Schema::hasColumn('client_locations', 'op_scheduled_at')) {
                    $table->dateTime('op_scheduled_at')->nullable()->after('handoff_status');
                }
                if (!Schema::hasColumn('client_locations', 'op_scheduled_by')) {
                    $table->unsignedBigInteger('op_scheduled_by')->nullable()->after('op_scheduled_at');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('client_locations')) {
            Schema::table('client_locations', function (Blueprint $table) {
                foreach (['op_scheduled_by', 'op_scheduled_at', 'handoff_status'] as $col) {
                    if (Schema::hasColumn('client_locations', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('quotations')) {
            Schema::table('quotations', function (Blueprint $table) {
                if (Schema::hasColumn('quotations', 'site_survey_info_id')) {
                    $table->dropColumn('site_survey_info_id');
                }
            });
        }

        if (Schema::hasTable('personnel_requests')) {
            Schema::table('personnel_requests', function (Blueprint $table) {
                foreach (['status', 'wage_rate', 'shift_info', 'site_survey_info_id', 'security_employment_contract_id'] as $col) {
                    if (Schema::hasColumn('personnel_requests', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('site_survey_infos')) {
            Schema::table('site_survey_infos', function (Blueprint $table) {
                foreach ([
                    'surveyed_at',
                    'survey_result_notes',
                    'equipment_notes',
                    'shift_info',
                    'guard_headcount',
                    'appointment_at',
                    'assigned_to',
                    'requested_by',
                    'status',
                    'quotation_id',
                    'website_quote_request_id',
                    'survey_no',
                ] as $col) {
                    if (Schema::hasColumn('site_survey_infos', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
