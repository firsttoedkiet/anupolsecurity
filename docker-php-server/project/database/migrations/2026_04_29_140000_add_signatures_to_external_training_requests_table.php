<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('external_training_requests', function (Blueprint $table) {
            $table->string('signer_requester_signature', 500)->nullable()->after('signer_requester_name');
            $table->string('signer_reviewer_signature', 500)->nullable()->after('signer_reviewer_name');
            $table->string('signer_approver_signature', 500)->nullable()->after('signer_approver_name');
            $table->string('signer_evidence_checker_signature', 500)->nullable()->after('signer_evidence_checker_name');
            $table->string('signer_final_approver_signature', 500)->nullable()->after('signer_final_approver_name');
        });
    }

    public function down(): void
    {
        Schema::table('external_training_requests', function (Blueprint $table) {
            $table->dropColumn([
                'signer_requester_signature',
                'signer_reviewer_signature',
                'signer_approver_signature',
                'signer_evidence_checker_signature',
                'signer_final_approver_signature',
            ]);
        });
    }
};
