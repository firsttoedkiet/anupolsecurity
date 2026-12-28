<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * TOR SYS-05: ตัวแปรตั้งผ่านหน้าจอ (general settings)
     * - เพดานเงินเบิก (จำนวนครั้ง/สัปดาห์-เดือน แทน hardcode ใน WithdrawMoneyService)
     * - วันเตือนหมดอายุ (training expiry reminder)
     * ค่า NULL = ใช้ default เดิมของระบบ
     */
    public function up(): void
    {
        if (! Schema::hasTable('general_settings')) {
            return;
        }

        $columns = [
            'withdraw_office_monthly_max' => 'ADD COLUMN withdraw_office_monthly_max SMALLINT UNSIGNED NULL COMMENT \'เพดานจำนวนครั้งเบิกพนักงานออฟฟิตต่อเดือน (default 4)\'',
            'withdraw_new_weekly_max' => 'ADD COLUMN withdraw_new_weekly_max SMALLINT UNSIGNED NULL COMMENT \'เพดานครั้งเบิก รปภ. ใหม่ ต่อสัปดาห์ ISO (default 7)\'',
            'withdraw_new_phase_max' => 'ADD COLUMN withdraw_new_phase_max SMALLINT UNSIGNED NULL COMMENT \'เพดานครั้งเบิกช่วง 7 วันแรกก่อนย้ายระดับ (default 7)\'',
            'expiry_warn_days' => 'ADD COLUMN expiry_warn_days SMALLINT UNSIGNED NULL COMMENT \'จำนวนวันก่อนหมดอายุที่จะเตือน training (default 7)\'',
        ];

        foreach ($columns as $column => $clause) {
            if (! Schema::hasColumn('general_settings', $column)) {
                DB::statement('ALTER TABLE general_settings '.$clause);
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('general_settings')) {
            return;
        }

        foreach (['withdraw_office_monthly_max', 'withdraw_new_weekly_max', 'withdraw_new_phase_max', 'expiry_warn_days'] as $column) {
            if (Schema::hasColumn('general_settings', $column)) {
                DB::statement('ALTER TABLE general_settings DROP COLUMN '.$column);
            }
        }
    }
};
