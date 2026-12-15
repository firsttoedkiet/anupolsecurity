<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $gsRows = DB::table('general_settings')->get();
        if ($gsRows->isEmpty()) {
            return;
        }

        $morningDefaults = [
            'lineup_notify' => '06:30',
            'normal_notify' => '06:55',
            'late_notify' => '07:06',
            'absent_notify' => '07:30',
        ];
        $nightDefaults = [
            'lineup_notify' => '18:30',
            'normal_notify' => '18:55',
            'late_notify' => '19:06',
            'absent_notify' => '19:30',
        ];

        foreach ($gsRows as $gs) {
            $parentId = $gs->parent_id;
            $dutyTimes = DB::table('duty_times')->where('parent_id', $parentId)->get();

            foreach ($dutyTimes as $dt) {
                $firstFrom = DB::table('duty_working_times')
                    ->where('duty_time_id', $dt->id)
                    ->where('parent_id', $parentId)
                    ->whereNotNull('from_time')
                    ->where('from_time', '!=', '')
                    ->min('from_time');

                $isMorning = $firstFrom && substr($firstFrom, 0, 5) < '12:00';
                $defaults = $isMorning ? $morningDefaults : $nightDefaults;

                $lineup = $gs->shift_morning_lineup_notify ?? $defaults['lineup_notify'];
                $normal = $gs->shift_morning_normal_notify ?? $defaults['normal_notify'];
                $late = $gs->shift_morning_late_notify ?? $defaults['late_notify'];
                $absent = $gs->shift_morning_absent_notify ?? $defaults['absent_notify'];
                if (!$isMorning) {
                    $lineup = $gs->shift_night_lineup_notify ?? $defaults['lineup_notify'];
                    $normal = $gs->shift_night_normal_notify ?? $defaults['normal_notify'];
                    $late = $gs->shift_night_late_notify ?? $defaults['late_notify'];
                    $absent = $gs->shift_night_absent_notify ?? $defaults['absent_notify'];
                }

                DB::table('general_setting_shift_notifications')->insertOrIgnore([
                    'parent_id' => $parentId,
                    'duty_time_id' => $dt->id,
                    'lineup_notify' => substr($lineup ?? $defaults['lineup_notify'], 0, 5),
                    'normal_notify' => substr($normal ?? $defaults['normal_notify'], 0, 5),
                    'late_notify' => substr($late ?? $defaults['late_notify'], 0, 5),
                    'absent_notify' => substr($absent ?? $defaults['absent_notify'], 0, 5),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        // No rollback - data migration
    }
};
