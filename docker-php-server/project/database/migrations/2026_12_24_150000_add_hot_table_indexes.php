<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * TOR SYS-09/19: index ครอบคลุม query หลักของหน้า list/report ที่สแกนทั้งตาราง
     * (filter หลักคือ parent_id + สถานะ/วันที่) — รันซ้ำได้: ข้ามถ้ามี index ที่
     * cover ลำดับคอลัมน์เดียวกันอยู่แล้ว (ดูจาก information_schema)
     */
    public function up(): void
    {
        $indexes = [
            'users' => [
                ['parent_id', 'is_active'],
                ['parent_id', 'type'],
            ],
            'attendances' => [
                ['parent_id', 'date'],
                ['guard_id', 'date'],
            ],
            'leaves' => [
                ['parent_id', 'status'],
                ['parent_id', 'start_date'],
            ],
            'expenses' => [
                ['parent_id', 'date'],
            ],
            'schedulings' => [
                ['parent_id', 'start_date', 'end_date'],
                ['guard_id'],
            ],
            'duty_working_times' => [
                ['parent_id', 'day'],
            ],
            'stock_movements' => [
                ['parent_id', 'created_at'],
                ['stock_item_id'],
            ],
            'invoice_new' => [
                ['parent_id', 'status'],
                ['parent_id', 'invoice_date'],
            ],
            'receipts' => [
                ['parent_id', 'status'],
                ['parent_id', 'receipt_date'],
            ],
            'purchase_orders' => [
                ['parent_id', 'status'],
                ['parent_id', 'order_date'],
            ],
            'goods_receipts' => [
                ['parent_id', 'status'],
                ['parent_id', 'receipt_date'],
            ],
            'reserve_money' => [
                ['parent_id', 'status'],
                ['parent_id', 'reserve_date'],
            ],
            'purchase_requests' => [
                ['parent_id', 'status'],
                ['parent_id', 'request_date'],
            ],
        ];

        foreach ($indexes as $table => $columnSets) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach ($columnSets as $columns) {
                if (! $this->allColumnsExist($table, $columns) || $this->indexCoversPrefix($table, $columns)) {
                    continue;
                }

                $name = substr($table.'_'.$implode('_', $columns).'_idx', 0, 64);
                DB::statement('ALTER TABLE `'.$table.'` ADD INDEX `'.$name.'` ('
                    .implode(', ', array_map(fn ($c) => '`'.$c.'`', $columns)).')');
            }
        }
    }

    public function down(): void
    {
        // ไม่ drop กลับ — index ที่เพิ่มอาจถูกใช้ร่วมกับ query อื่นอยู่แล้ว
    }

    private function allColumnsExist(string $table, array $columns): bool
    {
        foreach ($columns as $column) {
            if (! Schema::hasColumn($table, $column)) {
                return false;
            }
        }

        return true;
    }

    /**
     * จริงถ้ามี index ใดในตารางที่เรียงคอลัมน์หน้าสุดตรงกับ $columns (prefix cover)
     */
    private function indexCoversPrefix(string $table, array $columns): bool
    {
        $rows = DB::select(
            'SELECT index_name, seq_in_index, column_name
             FROM information_schema.statistics
             WHERE table_schema = DATABASE() AND table_name = ?
             GROUP BY index_name, seq_in_index, column_name
             ORDER BY index_name, seq_in_index',
            [$table]
        );

        $byIndex = [];
        foreach ($rows as $row) {
            $index = $row->index_name ?? $row->INDEX_NAME;
            $column = $row->column_name ?? $row->COLUMN_NAME;
            if ((string) $column !== '') {
                $byIndex[$index][] = (string) $column;
            }
        }

        foreach ($byIndex as $seq) {
            if (array_slice($seq, 0, count($columns)) === $columns) {
                return true;
            }
        }

        return false;
    }
};
