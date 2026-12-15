<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('external_training_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->index();
            $table->string('document_no', 50)->index();
            $table->string('requester_name', 255);
            $table->date('request_date');
            $table->string('course_name', 500);
            $table->string('organizing_agency', 500)->nullable();
            $table->string('venue', 500)->nullable();
            $table->string('training_dates_text', 500)->nullable();
            $table->json('objectives')->nullable();
            $table->string('signer_requester_name', 255)->nullable();
            $table->string('signer_reviewer_name', 255)->nullable();
            $table->string('signer_approver_name', 255)->nullable();
            $table->text('post_training_summary')->nullable();
            $table->boolean('eval_certification')->default(false);
            $table->boolean('eval_post_training_report')->default(false);
            $table->boolean('eval_supervisor_evaluation')->default(false);
            $table->boolean('eval_work_output')->default(false);
            $table->boolean('eval_other')->default(false);
            $table->string('eval_other_text', 500)->nullable();
            $table->string('signer_evidence_checker_name', 255)->nullable();
            $table->string('signer_final_approver_name', 255)->nullable();
            $table->unsignedBigInteger('created_by')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('external_training_request_participants', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('external_training_request_id');
            $table->foreign('external_training_request_id', 'etr_participants_req_fk')
                ->references('id')
                ->on('external_training_requests')
                ->cascadeOnDelete();
            $table->unsignedInteger('line_no')->default(0);
            $table->string('participant_name', 255);
            $table->string('department', 255)->nullable();
            $table->decimal('cost_per_person', 12, 2)->default(0);
            $table->text('remarks')->nullable();
            $table->index(['external_training_request_id', 'line_no'], 'etr_participants_line_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('external_training_request_participants');
        Schema::dropIfExists('external_training_requests');
    }
};
