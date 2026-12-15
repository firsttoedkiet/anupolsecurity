<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * ปรับ late_notify จากนาทีที่ 5 → นาทีที่ 6
     * (กันเคสเช็คอินตรง :05 แล้วถูกนับสาย / แจ้งเตือน)
     */
    public function up(): void
    {
        if (Schema::hasTable('general_setting_shift_notifications')) {
            DB::table('general_setting_shift_notifications')
                ->where('late_notify', '07:05')
                ->update(['late_notify' => '07:06', 'updated_at' => now()]);

            DB::table('general_setting_shift_notifications')
                ->where('late_notify', '19:05')
                ->update(['late_notify' => '19:06', 'updated_at' => now()]);
        }

        if (Schema::hasTable('general_settings')) {
            if (Schema::hasColumn('general_settings', 'shift_morning_late_notify')) {
                DB::table('general_settings')
                    ->where('shift_morning_late_notify', '07:05')
                    ->update(['shift_morning_late_notify' => '07:06', 'updated_at' => now()]);
            }
            if (Schema::hasColumn('general_settings', 'shift_night_late_notify')) {
                DB::table('general_settings')
                    ->where('shift_night_late_notify', '19:05')
                    ->update(['shift_night_late_notify' => '19:06', 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('general_setting_shift_notifications')) {
            DB::table('general_setting_shift_notifications')
                ->where('late_notify', '07:06')
                ->update(['late_notify' => '07:05', 'updated_at' => now()]);

            DB::table('general_setting_shift_notifications')
                ->where('late_notify', '19:06')
                ->update(['late_notify' => '19:05', 'updated_at' => now()]);
        }

        if (Schema::hasTable('general_settings')) {
            if (Schema::hasColumn('general_settings', 'shift_morning_late_notify')) {
                DB::table('general_settings')
                    ->where('shift_morning_late_notify', '07:06')
                    ->update(['shift_morning_late_notify' => '07:05', 'updated_at' => now()]);
            }
            if (Schema::hasColumn('general_settings', 'shift_night_late_notify')) {
                DB::table('general_settings')
                    ->where('shift_night_late_notify', '19:06')
                    ->update(['shift_night_late_notify' => '19:05', 'updated_at' => now()]);
            }
        }
    }
};
