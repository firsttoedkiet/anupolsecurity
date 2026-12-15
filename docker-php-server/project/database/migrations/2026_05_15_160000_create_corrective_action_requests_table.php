<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('corrective_action_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->index();

            $table->string('car_to', 500)->nullable();
            $table->string('document_no', 128)->nullable();

            $table->boolean('source_complaint')->default(false);
            $table->text('source_complaint_detail')->nullable();
            $table->boolean('source_internal_audit')->default(false);
            $table->boolean('source_non_conformity')->default(false);
            $table->text('source_non_conformity_detail')->nullable();
            $table->boolean('source_ncr')->default(false);
            $table->string('source_ncr_reference', 255)->nullable();
            $table->boolean('source_procurement')->default(false);
            $table->text('source_procurement_detail')->nullable();
            $table->boolean('source_other')->default(false);
            $table->text('source_other_detail')->nullable();

            $table->string('nc_severity', 16)->nullable()->comment('major|minor');
            $table->text('nc_description')->nullable();

            $table->string('proposed_by_name', 255)->nullable();
            $table->string('receiver_name', 255)->nullable();
            $table->date('initiation_date')->nullable();
            $table->string('mr_name', 255)->nullable();
            $table->date('mr_ack_date')->nullable();

            $table->text('cause_analysis')->nullable();

            $table->string('responsible_person_name', 255)->nullable();
            $table->date('cap_plan_date')->nullable();
            $table->text('correction_plan')->nullable();
            $table->date('target_completion_date')->nullable();

            $table->string('responsible_confirm_name', 255)->nullable();
            $table->date('responsible_confirm_date')->nullable();

            $table->text('follow_up_result')->nullable();
            $table->string('closure_status', 24)->nullable()->comment('closed|not_closed');
            $table->date('target_completion_date_second')->nullable();

            $table->string('closing_proposed_by_name', 255)->nullable();
            $table->date('closing_proposed_date')->nullable();
            $table->string('closing_mr_name', 255)->nullable();
            $table->date('closing_mr_date')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('corrective_action_requests');
    }
};
