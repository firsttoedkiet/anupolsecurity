<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('disciplinary_actions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->index();
            $table->date('document_date')->nullable();

            $table->string('accuser_name', 255)->nullable();
            $table->string('accuser_position', 255)->nullable();
            $table->string('accuser_department', 255)->nullable();

            $table->string('accused_name', 255)->nullable();
            $table->string('accused_employee_code', 64)->nullable();
            $table->string('accused_position', 255)->nullable();
            $table->string('accused_department', 255)->nullable();

            $table->dateTime('incident_at')->nullable();
            $table->text('misconduct_description')->nullable();

            $table->string('plea', 16)->nullable()->comment('confess|deny');
            $table->text('accused_explanation')->nullable();
            $table->date('accused_response_date')->nullable();

            $table->unsignedSmallInteger('prior_offense_count')->nullable();
            $table->text('last_punishment_result')->nullable();
            $table->text('disciplinary_reasoning')->nullable();

            $table->string('violation_type', 255)->nullable();
            $table->string('violation_clause', 255)->nullable();
            $table->unsignedSmallInteger('offense_occurrence_no')->nullable();

            $table->boolean('punishment_verbal_warning')->default(false);
            $table->boolean('punishment_written_warning')->default(false);
            $table->boolean('punishment_probation_bond')->default(false);
            $table->decimal('punishment_probation_amount_thb', 12, 2)->nullable();
            $table->boolean('punishment_compensation')->default(false);
            $table->boolean('punishment_training')->default(false);
            $table->boolean('punishment_deduct_insurance')->default(false);
            $table->boolean('punishment_demotion')->default(false);
            $table->boolean('punishment_dismissal')->default(false);
            $table->boolean('punishment_other')->default(false);
            $table->text('punishment_other_detail')->nullable();

            $table->date('supervisor_signed_at')->nullable();
            $table->date('unit_head_signed_at')->nullable();

            $table->string('recipient_stance', 16)->nullable()->comment('accept|appeal');
            $table->text('recipient_accept_detail')->nullable();
            $table->text('recipient_appeal_detail')->nullable();
            $table->date('punished_signed_at')->nullable();
            $table->date('md_acknowledged_at')->nullable();

            $table->string('accuser_signature_image', 512)->nullable();
            $table->string('accused_signature_image', 512)->nullable();
            $table->string('witness1_signature_image', 512)->nullable();
            $table->string('witness2_signature_image', 512)->nullable();
            $table->string('supervisor_signature_image', 512)->nullable();
            $table->string('unit_head_signature_image', 512)->nullable();
            $table->string('punished_signature_image', 512)->nullable();
            $table->string('managing_director_signature_image', 512)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('disciplinary_actions');
    }
};
