<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('safect_stock_reports', function (Blueprint $table) {
            if (! Schema::hasColumn('safect_stock_reports', 'report_day')) {
                $table->unsignedTinyInteger('report_day')->default(1)->after('client_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('safect_stock_reports', function (Blueprint $table) {
            if (Schema::hasColumn('safect_stock_reports', 'report_day')) {
                $table->dropColumn('report_day');
            }
        });
    }
};
