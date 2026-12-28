<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('wage_rate_agreements')) {
            Schema::create('wage_rate_agreements', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('parent_id')->default(0)->index();
                $table->string('agreement_no', 50);
                $table->unsignedBigInteger('client_id')->nullable()->index(); // clients.id
                $table->unsignedBigInteger('client_location_id')->nullable();
                $table->unsignedBigInteger('quotation_id')->nullable();
                $table->unsignedBigInteger('site_survey_info_id')->nullable();
                $table->unsignedBigInteger('security_employment_contract_id')->nullable();
                $table->unsignedInteger('headcount')->default(0);
                $table->string('shift_info', 255)->nullable();
                $table->decimal('monthly_rate_per_guard', 12, 2)->default(0);
                $table->decimal('total_monthly_amount', 12, 2)->default(0);
                $table->date('effective_date')->nullable();
                $table->text('notes')->nullable();
                $table->string('status', 30)->default('pre_contract_draft');
                $table->unsignedBigInteger('assigned_role_id')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->dateTime('approved_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('contract_addendums')) {
            Schema::create('contract_addendums', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('parent_id')->default(0)->index();
                $table->unsignedBigInteger('security_employment_contract_id')->index();
                $table->string('addendum_no', 50);
                $table->date('effective_date');
                $table->integer('headcount_delta');
                $table->unsignedInteger('old_headcount')->default(0);
                $table->unsignedInteger('new_headcount')->default(0);
                $table->decimal('monthly_rate_delta', 12, 2)->default(0);
                $table->decimal('new_monthly_total', 12, 2)->default(0);
                $table->text('reason')->nullable();
                $table->string('status', 30)->default('draft');
                $table->unsignedBigInteger('invoice_new_id')->nullable();
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->dateTime('approved_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('contract_addendums');
        Schema::dropIfExists('wage_rate_agreements');
    }
};
