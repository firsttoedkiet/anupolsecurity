<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * TOR SYS / PDPA: ขยายคอลัมน์เลขบัตรประชาชน/เลขผู้เสียภาษีให้พอเก็บ
     * ciphertext (encrypted cast) — varchar(512) null ปลอดภัยทุกความยาวเดิม
     * ลำดับ deploy: rotate APP_KEY (ถ้าทำ) → deploy → มานำนี้ → app:pii-encrypt
     */
    public function up(): void
    {
        $targets = [
            ['job_applications', 'id_card_number'],
            ['guards', 'tax_id'],
            ['permanent_employee_registers', 'national_id'],
            ['personnel_verifications', 'national_id'],
            ['third_party_records', 'id_card'],
        ];

        foreach ($targets as [$table, $column]) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
                continue;
            }

            $row = DB::selectOne(
                'SELECT character_maximum_length AS len FROM information_schema.columns
                 WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?',
                [$table, $column]
            );
            $len = $row && isset($row->len) ? (int) $row->len : 0;

            if ($len > 0 && $len < 512) {
                DB::statement("ALTER TABLE `{$table}` MODIFY `{$column}` VARCHAR(512) NULL");
            }
        }
    }

    public function down(): void
    {
        // ไม่หุบคอลัมน์กลับ — ค่าที่ encrypt แล้วยาวเกินของเดิม จะพังทันที
    }
};
