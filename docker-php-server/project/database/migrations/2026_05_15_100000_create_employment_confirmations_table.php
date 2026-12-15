<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employment_confirmations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->index();
            $table->date('letter_issued_date');
            $table->date('work_start_date');
            $table->string('agency_name', 500);
            $table->string('contract_party_name', 500);
            $table->text('contract_party_address');
            $table->string('contract_party_phone', 100)->nullable();
            $table->string('contract_party_fax', 100)->nullable();
            $table->string('contract_signatory_name', 255);
            $table->string('employer_representative_name', 255);
            $table->string('billing_submit_detail', 500)->nullable();
            $table->string('billing_place', 500)->nullable();
            $table->string('billing_contact', 255)->nullable();
            $table->string('cheque_collect_detail', 500)->nullable();
            $table->string('cheque_collect_place', 500)->nullable();
            $table->string('cheque_collect_contact', 255)->nullable();
            $table->unsignedSmallInteger('credit_days')->nullable();
            $table->unsignedInteger('manpower_guards')->default(0);
            $table->unsignedInteger('manpower_team_leaders')->default(0);
            $table->decimal('rate_guard_baht_month', 12, 2)->default(0);
            $table->decimal('rate_leader_baht_month', 12, 2)->default(0);
            $table->text('agency_nature')->nullable();
            $table->text('duties_summary')->nullable();
            $table->string('contractor_print_name', 255)->nullable();
            $table->string('employer_print_name', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employment_confirmations');
    }
};
