<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('security_employment_contracts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->index();
            $table->string('contract_no', 80);
            $table->date('contract_date');
            $table->string('contractor_company_name', 500);
            $table->text('contractor_address');
            $table->string('contractor_rep_name', 255);
            $table->string('contractor_rep_title', 255)->nullable();
            $table->string('employer_company_name', 500);
            $table->text('employer_address');
            $table->string('employer_rep_name', 255);
            $table->string('employer_rep_title', 255)->nullable();
            $table->text('site_location_detail');
            $table->date('contract_start_date');
            $table->date('contract_end_date');
            $table->unsignedSmallInteger('renewal_period_months')->default(12);
            $table->unsignedTinyInteger('head_count')->default(2);
            $table->decimal('head_team_monthly_fee', 15, 2)->default(0);
            $table->unsignedTinyInteger('guard_count')->default(4);
            $table->decimal('guard_team_monthly_fee', 15, 2)->default(0);
            $table->decimal('subtotal_amount', 15, 2)->default(0);
            $table->decimal('vat_rate', 5, 2)->default(7);
            $table->decimal('vat_amount', 15, 2)->default(0);
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->string('total_amount_thai', 500)->nullable();
            $table->decimal('liability_cap_amount', 15, 2)->default(50000);
            $table->string('status', 20)->default('draft');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('security_employment_contracts');
    }
};
