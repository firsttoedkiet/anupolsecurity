<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_requests', function (Blueprint $table) {
            $table->string('preparer_signature', 500)->nullable()->after('signed_attachment');
            $table->string('reviewer_signature', 500)->nullable()->after('preparer_signature');
            $table->string('approver_signature', 500)->nullable()->after('reviewer_signature');
        });
    }

    public function down(): void
    {
        Schema::table('purchase_requests', function (Blueprint $table) {
            $table->dropColumn(['preparer_signature', 'reviewer_signature', 'approver_signature']);
        });
    }
};
