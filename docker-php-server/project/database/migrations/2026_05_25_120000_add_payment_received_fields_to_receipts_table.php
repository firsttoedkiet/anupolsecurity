<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('receipts', function (Blueprint $table) {
            $table->date('payment_received_date')->nullable()->after('receipt_date');
            $table->decimal('actual_received_amount', 15, 2)->nullable()->after('payment_received_date');
        });
    }

    public function down(): void
    {
        Schema::table('receipts', function (Blueprint $table) {
            $table->dropColumn(['payment_received_date', 'actual_received_amount']);
        });
    }
};
