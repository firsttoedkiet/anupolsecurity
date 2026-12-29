<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const DOCUMENTS = ['invoice_new', 'receipts', 'credit_note_tax_invoices'];

    private const PURCHASE_REQUEST_DATES = ['preparer_signed_at', 'reviewer_signed_at', 'approver_signed_at'];

    public function up(): void
    {
        foreach (self::DOCUMENTS as $name) {
            if (!Schema::hasColumn($name, 'signature_log')) {
                Schema::table($name, fn (Blueprint $table) => $table->json('signature_log')->nullable());
            }
        }
        foreach (self::PURCHASE_REQUEST_DATES as $column) {
            if (!Schema::hasColumn('purchase_requests', $column)) {
                Schema::table('purchase_requests', fn (Blueprint $table) => $table->timestamp($column)->nullable());
            }
        }
    }

    public function down(): void
    {
        foreach (self::DOCUMENTS as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn('signature_log'));
        }
        Schema::table('purchase_requests', fn (Blueprint $table) => $table->dropColumn(self::PURCHASE_REQUEST_DATES));
    }
};
