<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->index();
            $table->date('request_date');
            $table->string('dar_no', 255)->nullable();

            $table->boolean('req_new_document')->default(false);
            $table->boolean('req_cancel_document')->default(false);
            $table->boolean('req_uncontrolled_copy')->default(false);
            $table->boolean('req_change_revision')->default(false);
            $table->boolean('req_controlled_copy')->default(false);
            $table->boolean('req_other')->default(false);
            $table->string('req_other_detail', 500)->nullable();

            $table->boolean('dtype_qm')->default(false);
            $table->boolean('dtype_wi')->default(false);
            $table->boolean('dtype_pm')->default(false);
            $table->boolean('dtype_fm')->default(false);
            $table->boolean('dtype_other')->default(false);
            $table->string('dtype_other_detail', 500)->nullable();

            $table->string('original_document_name', 500)->nullable();
            $table->string('original_code', 255)->nullable();
            $table->string('original_revision_no', 50)->nullable();
            $table->date('original_effective_date')->nullable();

            $table->string('new_revision_no', 50)->nullable();
            $table->date('new_effective_date')->nullable();
            $table->string('revised_page', 255)->nullable();
            $table->unsignedInteger('revised_pages_count')->nullable();
            $table->text('revision_details')->nullable();

            $table->boolean('attachments_has')->nullable();
            $table->text('attachments_note')->nullable();

            $table->string('requester_name', 255)->nullable();
            $table->string('reviewer_name', 255)->nullable();
            $table->string('approver_name', 255)->nullable();

            $table->timestamps();
        });

        Schema::create('document_request_distribution_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_request_id')->constrained('document_requests')->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('recipient_name', 255)->nullable();
            $table->string('department', 255)->nullable();
            $table->date('receive_date')->nullable();
            $table->date('return_date')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_request_distribution_rows');
        Schema::dropIfExists('document_requests');
    }
};
