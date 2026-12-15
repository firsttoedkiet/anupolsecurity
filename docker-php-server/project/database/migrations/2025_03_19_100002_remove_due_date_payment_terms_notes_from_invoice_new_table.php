<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoice_new', function (Blueprint $table) {
            $table->dropColumn(['due_date', 'payment_terms', 'notes']);
        });
    }

    public function down(): void
    {
        Schema::table('invoice_new', function (Blueprint $table) {
            $table->date('due_date')->nullable()->after('invoice_date');
            $table->string('payment_terms')->nullable()->after('book_no');
            $table->text('notes')->nullable()->after('ref_no');
        });
    }
};
