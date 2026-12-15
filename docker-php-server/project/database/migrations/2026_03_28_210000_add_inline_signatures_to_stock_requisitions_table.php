<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_requisitions', function (Blueprint $table) {
            $table->string('requester_signature', 500)->nullable()->after('signed_attachment');
            $table->string('approver_issue_signature', 500)->nullable()->after('requester_signature');
            $table->string('approver_disburse_signature', 500)->nullable()->after('approver_issue_signature');
            $table->string('material_receiver_signature', 500)->nullable()->after('approver_disburse_signature');
            $table->string('recorder_signature', 500)->nullable()->after('material_receiver_signature');
        });
    }

    public function down(): void
    {
        Schema::table('stock_requisitions', function (Blueprint $table) {
            $table->dropColumn([
                'requester_signature',
                'approver_issue_signature',
                'approver_disburse_signature',
                'material_receiver_signature',
                'recorder_signature',
            ]);
        });
    }
};
