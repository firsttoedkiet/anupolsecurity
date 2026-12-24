<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tables that must support soft deletes ("void") plus audit trails.
     *
     * PayRoll, Training (course/content/question), LoggedHistory and
     * UsageHistory already have deleted_at and are intentionally not listed
     * here. Every operation is guarded with
     * hasTable/hasColumn so this migration is safe to re-run.
     *
     * @var array<int, string>
     */
    private array $softDeleteTables = [
        'clients',
        'guards',
        'contracts',
        'contract_users',
        'quotations',
        'invoice_new',
        'receipts',
        'credit_note_tax_invoices',
        'purchase_requests',
        'purchase_orders',
        'goods_receipts',
        'stock_requisitions',
        'stock_items',
        'expenses',
        'leaves',
        'personnel_requests',
        'site_survey_infos',
        'wage_rate_agreements',
        'contract_addendums',
        'security_employment_contracts',
        'job_applications',
        'withdraw_money',
        'reserve_money',
    ];

    public function up(): void
    {
        foreach ($this->softDeleteTables as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            if (Schema::hasColumn($tableName, 'deleted_at')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table): void {
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('void_histories')) {
            Schema::create('void_histories', function (Blueprint $table): void {
                $table->id();
                $table->string('voidable_type');
                $table->unsignedBigInteger('voidable_id');
                $table->string('action', 20);
                $table->text('reason');
                $table->unsignedBigInteger('user_id')->nullable();
                $table->unsignedBigInteger('parent_id')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->timestamps();

                $table->index(['voidable_type', 'voidable_id']);
            });
        }

        if (! Schema::hasTable('model_audits')) {
            Schema::create('model_audits', function (Blueprint $table): void {
                $table->id();
                $table->string('table_name');
                $table->unsignedBigInteger('record_id');
                $table->string('event', 20);
                $table->unsignedBigInteger('user_id')->nullable();
                $table->unsignedBigInteger('parent_id')->nullable();
                $table->json('before')->nullable();
                $table->json('after')->nullable();
                $table->text('reason')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->timestamps();

                $table->index(['table_name', 'record_id']);
                $table->index('created_at');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('model_audits');
        Schema::dropIfExists('void_histories');

        foreach (array_reverse($this->softDeleteTables) as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            if (! Schema::hasColumn($tableName, 'deleted_at')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropSoftDeletes();
            });
        }
    }
};
