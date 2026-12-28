<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_count_items', function (Blueprint $table) {
            $table->string('lot_no', 255)->nullable();
            $table->decimal('unit_cost', 12, 2)->nullable();
            $table->decimal('variance_value', 14, 2)->nullable();
        });
        Schema::table('stock_counts', function (Blueprint $table) {
            $table->string('accounting_ref', 100)->nullable();
            $table->unsignedBigInteger('accounting_recorded_by')->nullable();
            $table->timestamp('accounting_recorded_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('stock_count_items', fn (Blueprint $table) => $table->dropColumn(['lot_no', 'unit_cost', 'variance_value']));
        Schema::table('stock_counts', fn (Blueprint $table) => $table->dropColumn(['accounting_ref', 'accounting_recorded_by', 'accounting_recorded_at']));
    }
};
