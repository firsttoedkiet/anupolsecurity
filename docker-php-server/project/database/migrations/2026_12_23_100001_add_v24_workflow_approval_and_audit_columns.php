<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('marketing_workflow_logs')) {
            Schema::create('marketing_workflow_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('parent_id')->default(2)->index();
                $table->string('subject_type', 40);
                $table->unsignedBigInteger('subject_id');
                $table->string('action', 60);
                $table->string('from_status', 40)->nullable();
                $table->string('to_status', 40)->nullable();
                $table->text('note')->nullable();
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('actor_name', 191)->nullable();
                $table->string('actor_role', 80)->nullable();
                $table->timestamps();

                $table->index(['subject_type', 'subject_id'], 'mwl_subject_idx');
            });
        }

        if (Schema::hasTable('site_survey_infos')) {
            Schema::table('site_survey_infos', function (Blueprint $table) {
                if (!Schema::hasColumn('site_survey_infos', 'patrol_user_id')) {
                    $table->unsignedBigInteger('patrol_user_id')->nullable()->after('assigned_to');
                }
                if (!Schema::hasColumn('site_survey_infos', 'patrol_accepted_at')) {
                    $table->timestamp('patrol_accepted_at')->nullable()->after('patrol_user_id');
                }
                if (!Schema::hasColumn('site_survey_infos', 'patrol_started_at')) {
                    $table->timestamp('patrol_started_at')->nullable()->after('patrol_accepted_at');
                }
                if (!Schema::hasColumn('site_survey_infos', 'patrol_submitted_at')) {
                    $table->timestamp('patrol_submitted_at')->nullable()->after('patrol_started_at');
                }
                if (!Schema::hasColumn('site_survey_infos', 'op_review_status')) {
                    $table->string('op_review_status', 30)->nullable()->after('patrol_submitted_at');
                }
                if (!Schema::hasColumn('site_survey_infos', 'op_review_note')) {
                    $table->text('op_review_note')->nullable()->after('op_review_status');
                }
                if (!Schema::hasColumn('site_survey_infos', 'op_reviewed_by')) {
                    $table->unsignedBigInteger('op_reviewed_by')->nullable()->after('op_review_note');
                }
                if (!Schema::hasColumn('site_survey_infos', 'op_reviewed_at')) {
                    $table->timestamp('op_reviewed_at')->nullable()->after('op_reviewed_by');
                }
                if (!Schema::hasColumn('site_survey_infos', 'latitude')) {
                    $table->decimal('latitude', 10, 7)->nullable()->after('location');
                }
                if (!Schema::hasColumn('site_survey_infos', 'longitude')) {
                    $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
                }
                if (!Schema::hasColumn('site_survey_infos', 'special_points')) {
                    $table->text('special_points')->nullable()->after('equipment_notes');
                }
            });
        }

        if (Schema::hasTable('quotations')) {
            Schema::table('quotations', function (Blueprint $table) {
                if (!Schema::hasColumn('quotations', 'approval_status')) {
                    $table->string('approval_status', 30)->default('draft')->after('vat_included');
                }
                if (!Schema::hasColumn('quotations', 'executive_note')) {
                    $table->text('executive_note')->nullable()->after('approval_status');
                }
                if (!Schema::hasColumn('quotations', 'executive_reviewed_by')) {
                    $table->unsignedBigInteger('executive_reviewed_by')->nullable()->after('executive_note');
                }
                if (!Schema::hasColumn('quotations', 'executive_reviewed_at')) {
                    $table->timestamp('executive_reviewed_at')->nullable()->after('executive_reviewed_by');
                }
                if (!Schema::hasColumn('quotations', 'customer_status')) {
                    $table->string('customer_status', 30)->default('pending')->after('executive_reviewed_at');
                }
                if (!Schema::hasColumn('quotations', 'customer_rejection_reason')) {
                    $table->text('customer_rejection_reason')->nullable()->after('customer_status');
                }
                if (!Schema::hasColumn('quotations', 'needs_resurvey')) {
                    $table->boolean('needs_resurvey')->default(false)->after('customer_rejection_reason');
                }
                if (!Schema::hasColumn('quotations', 'revision_no')) {
                    $table->unsignedSmallInteger('revision_no')->default(1)->after('needs_resurvey');
                }
            });
        }

        if (Schema::hasTable('security_employment_contracts')) {
            Schema::table('security_employment_contracts', function (Blueprint $table) {
                if (!Schema::hasColumn('security_employment_contracts', 'executive_approval_status')) {
                    $table->string('executive_approval_status', 30)->default('draft')->after('status');
                }
                if (!Schema::hasColumn('security_employment_contracts', 'executive_note')) {
                    $table->text('executive_note')->nullable()->after('executive_approval_status');
                }
                if (!Schema::hasColumn('security_employment_contracts', 'executive_reviewed_by')) {
                    $table->unsignedBigInteger('executive_reviewed_by')->nullable()->after('executive_note');
                }
                if (!Schema::hasColumn('security_employment_contracts', 'executive_reviewed_at')) {
                    $table->timestamp('executive_reviewed_at')->nullable()->after('executive_reviewed_by');
                }
                if (!Schema::hasColumn('security_employment_contracts', 'customer_sign_status')) {
                    $table->string('customer_sign_status', 30)->default('pending')->after('executive_reviewed_at');
                }
                if (!Schema::hasColumn('security_employment_contracts', 'customer_revision_note')) {
                    $table->text('customer_revision_note')->nullable()->after('customer_sign_status');
                }
                if (!Schema::hasColumn('security_employment_contracts', 'revision_no')) {
                    $table->unsignedSmallInteger('revision_no')->default(1)->after('customer_revision_note');
                }
            });
        }

        if (Schema::hasTable('stock_requisitions')) {
            Schema::table('stock_requisitions', function (Blueprint $table) {
                if (!Schema::hasColumn('stock_requisitions', 'security_employment_contract_id')) {
                    $table->unsignedBigInteger('security_employment_contract_id')->nullable()->after('client_location_id');
                }
                if (!Schema::hasColumn('stock_requisitions', 'site_survey_info_id')) {
                    $table->unsignedBigInteger('site_survey_info_id')->nullable()->after('security_employment_contract_id');
                }
            });
        }
    }

    public function down(): void
    {
        // Non-destructive incremental migration; down intentionally omits dropping columns in production.
    }
};
