<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoice_new_items', function (Blueprint $table) {
            $table->boolean('is_deduction')->default(false)->after('amount');
        });

        Schema::table('receipt_items', function (Blueprint $table) {
            $table->boolean('is_deduction')->default(false)->after('amount');
        });
    }

    public function down(): void
    {
        Schema::table('invoice_new_items', function (Blueprint $table) {
            $table->dropColumn('is_deduction');
        });

        Schema::table('receipt_items', function (Blueprint $table) {
            $table->dropColumn('is_deduction');
        });
    }
};
