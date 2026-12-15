<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('safect_stock_reports', function (Blueprint $table) {
            if (! Schema::hasColumn('safect_stock_reports', 'period_month')) {
                $table->unsignedTinyInteger('period_month')->nullable()->after('report_day');
            }
            if (! Schema::hasColumn('safect_stock_reports', 'period_year_be')) {
                $table->unsignedSmallInteger('period_year_be')->nullable()->after('period_month');
            }
        });

        if (Schema::hasColumn('safect_stock_reports', 'period_month')) {
            DB::table('safect_stock_reports')->orderBy('id')->chunkById(100, function ($rows): void {
                foreach ($rows as $row) {
                    DB::table('safect_stock_reports')->where('id', $row->id)->update([
                        'period_month' => $row->month,
                        'period_year_be' => $row->year_be,
                    ]);
                }
            });
        }
    }

    public function down(): void
    {
        Schema::table('safect_stock_reports', function (Blueprint $table) {
            if (Schema::hasColumn('safect_stock_reports', 'period_year_be')) {
                $table->dropColumn('period_year_be');
            }
            if (Schema::hasColumn('safect_stock_reports', 'period_month')) {
                $table->dropColumn('period_month');
            }
        });
    }
};
