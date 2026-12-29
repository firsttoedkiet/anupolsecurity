<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const NUMBERS = [
        'stock_requisitions' => ['requisition_no'],
        'purchase_requests' => ['document_no', 'reference_no'],
        'purchase_orders' => ['document_no', 'reference_no'],
        'goods_receipts' => ['reference_no'],
        'uniform_returns' => ['return_no'],
        'stock_counts' => ['count_no'],
    ];

    public function up(): void
    {
        // ตรวจทุกตารางก่อน ถ้ามีเลขซ้ำจะหยุดโดยยังไม่แก้ตารางใด
        $duplicates = [];
        foreach (self::NUMBERS as $table => $columns) {
            foreach ($columns as $column) {
                $count = DB::table($table)->select('parent_id', $column)->whereNotNull($column)
                    ->groupBy('parent_id', $column)->havingRaw('COUNT(*) > 1')->get()->count();
                if ($count > 0) {
                    $duplicates[] = "{$table}.{$column} ({$count})";
                }
            }
        }
        if ($duplicates) {
            throw new RuntimeException('พบเลขเอกสารซ้ำ ต้องแก้ก่อนรัน migration นี้: ' . implode(', ', $duplicates));
        }

        foreach (self::NUMBERS as $table => $columns) {
            Schema::table($table, function (Blueprint $t) use ($table, $columns) {
                foreach ($columns as $column) {
                    $t->unique(['parent_id', $column], "{$table}_{$column}_running_no_unique");
                }
            });
        }
    }

    public function down(): void
    {
        foreach (self::NUMBERS as $table => $columns) {
            Schema::table($table, function (Blueprint $t) use ($table, $columns) {
                foreach ($columns as $column) {
                    $t->dropUnique("{$table}_{$column}_running_no_unique");
                }
            });
        }
    }
};
