<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Alter users.email to nullable while preserving users_email_unique index
        // (using raw SQL because doctrine/dbal ^4.4 is incompatible with Laravel 9 Schema::change())
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'email')) {
            $driver = DB::getDriverName();
            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                DB::statement('ALTER TABLE `users` MODIFY `email` VARCHAR(191) NULL');
            }
        }

        if (Schema::hasTable('clients')) {
            Schema::table('clients', function (Blueprint $table) {
                if (!Schema::hasColumn('clients', 'contact_person')) {
                    $table->string('contact_person', 255)->nullable()->after('tax_id');
                }
                if (!Schema::hasColumn('clients', 'contact_phone')) {
                    $table->string('contact_phone', 50)->nullable()->after('contact_person');
                }
                if (!Schema::hasColumn('clients', 'authorized_signatory_name')) {
                    $table->string('authorized_signatory_name', 255)->nullable()->after('contact_phone');
                }
                if (!Schema::hasColumn('clients', 'authorized_signatory_title')) {
                    $table->string('authorized_signatory_title', 255)->nullable()->after('authorized_signatory_name');
                }
                if (!Schema::hasColumn('clients', 'billing_day')) {
                    $table->unsignedTinyInteger('billing_day')->nullable()->after('authorized_signatory_title');
                }
                if (!Schema::hasColumn('clients', 'billing_cycle')) {
                    $table->string('billing_cycle', 30)->nullable()->after('billing_day');
                }
                if (!Schema::hasColumn('clients', 'billing_condition')) {
                    $table->text('billing_condition')->nullable()->after('billing_cycle');
                }
            });
        }

        if (Schema::hasTable('security_employment_contracts')) {
            Schema::table('security_employment_contracts', function (Blueprint $table) {
                if (!Schema::hasColumn('security_employment_contracts', 'client_id')) {
                    $table->unsignedBigInteger('client_id')->nullable()->after('parent_id');
                    $table->index('client_id', 'sec_emp_contracts_client_id_idx');
                }
                if (!Schema::hasColumn('security_employment_contracts', 'quotation_id')) {
                    $table->unsignedBigInteger('quotation_id')->nullable()->after('client_id');
                    $table->index('quotation_id', 'sec_emp_contracts_quotation_id_idx');
                }
                if (!Schema::hasColumn('security_employment_contracts', 'template_version_id')) {
                    $table->unsignedBigInteger('template_version_id')->nullable()->after('quotation_id');
                    $table->index('template_version_id', 'sec_emp_contracts_tpl_ver_id_idx');
                }
                if (!Schema::hasColumn('security_employment_contracts', 'parent_contract_id')) {
                    $table->unsignedBigInteger('parent_contract_id')->nullable()->after('template_version_id');
                    $table->index('parent_contract_id', 'sec_emp_contracts_parent_contract_id_idx');
                }
                if (!Schema::hasColumn('security_employment_contracts', 'client_draft_pdf_path')) {
                    $table->string('client_draft_pdf_path', 500)->nullable()->after('signed_attachment');
                }
                if (!Schema::hasColumn('security_employment_contracts', 'postal_tracking_no')) {
                    $table->string('postal_tracking_no', 100)->nullable()->after('client_draft_pdf_path');
                }
                if (!Schema::hasColumn('security_employment_contracts', 'postal_carrier')) {
                    $table->string('postal_carrier', 100)->nullable()->after('postal_tracking_no');
                }
                if (!Schema::hasColumn('security_employment_contracts', 'sent_date')) {
                    $table->date('sent_date')->nullable()->after('postal_carrier');
                }
                if (!Schema::hasColumn('security_employment_contracts', 'signed_received_date')) {
                    $table->date('signed_received_date')->nullable()->after('sent_date');
                }
                if (!Schema::hasColumn('security_employment_contracts', 'is_master_copy')) {
                    $table->boolean('is_master_copy')->default(false)->after('signed_received_date');
                }
            });
        }

        if (Schema::hasTable('personnel_requests')) {
            Schema::table('personnel_requests', function (Blueprint $table) {
                if (!Schema::hasColumn('personnel_requests', 'client_id')) {
                    $table->unsignedBigInteger('client_id')->nullable()->after('parent_id');
                    $table->index('client_id', 'personnel_requests_client_id_idx');
                }
                if (!Schema::hasColumn('personnel_requests', 'client_location_id')) {
                    $table->unsignedBigInteger('client_location_id')->nullable()->after('client_id');
                    $table->index('client_location_id', 'personnel_requests_client_loc_id_idx');
                }
            });
        }

        if (Schema::hasTable('site_survey_infos')) {
            Schema::table('site_survey_infos', function (Blueprint $table) {
                if (!Schema::hasColumn('site_survey_infos', 'client_id')) {
                    $table->unsignedBigInteger('client_id')->nullable()->after('parent_id');
                    $table->index('client_id', 'site_survey_infos_client_id_idx');
                }
                if (!Schema::hasColumn('site_survey_infos', 'client_location_id')) {
                    $table->unsignedBigInteger('client_location_id')->nullable()->after('client_id');
                    $table->index('client_location_id', 'site_survey_infos_client_loc_id_idx');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('site_survey_infos')) {
            Schema::table('site_survey_infos', function (Blueprint $table) {
                foreach (['client_location_id', 'client_id'] as $col) {
                    if (Schema::hasColumn('site_survey_infos', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('personnel_requests')) {
            Schema::table('personnel_requests', function (Blueprint $table) {
                foreach (['client_location_id', 'client_id'] as $col) {
                    if (Schema::hasColumn('personnel_requests', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('security_employment_contracts')) {
            Schema::table('security_employment_contracts', function (Blueprint $table) {
                foreach ([
                    'is_master_copy',
                    'signed_received_date',
                    'sent_date',
                    'postal_carrier',
                    'postal_tracking_no',
                    'client_draft_pdf_path',
                    'parent_contract_id',
                    'template_version_id',
                    'quotation_id',
                    'client_id',
                ] as $col) {
                    if (Schema::hasColumn('security_employment_contracts', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('clients')) {
            Schema::table('clients', function (Blueprint $table) {
                foreach ([
                    'billing_condition',
                    'billing_cycle',
                    'billing_day',
                    'authorized_signatory_title',
                    'authorized_signatory_name',
                    'contact_phone',
                    'contact_person',
                ] as $col) {
                    if (Schema::hasColumn('clients', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
