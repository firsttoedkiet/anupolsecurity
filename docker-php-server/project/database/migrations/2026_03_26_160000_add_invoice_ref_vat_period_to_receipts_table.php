<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('receipts', function (Blueprint $table) {
            $table->unsignedBigInteger('invoice_new_id')->nullable()->after('client_id');
            $table->boolean('vat_included')->default(true);
            $table->date('period_start_date')->nullable();
            $table->date('period_end_date')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('receipts', function (Blueprint $table) {
            $table->dropColumn(['invoice_new_id', 'vat_included', 'period_start_date', 'period_end_date']);
        });
    }
};
