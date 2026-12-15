<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('stock_items')) {
            return;
        }
        Schema::table('stock_items', function (Blueprint $table) {
            if (Schema::hasColumn('stock_items', 'safect_report_item_key')) {
                $table->dropColumn('safect_report_item_key');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('stock_items')) {
            return;
        }
        Schema::table('stock_items', function (Blueprint $table) {
            if (! Schema::hasColumn('stock_items', 'safect_report_item_key')) {
                $table->string('safect_report_item_key', 64)->nullable()->after('warehouse_id');
            }
        });
    }
};
