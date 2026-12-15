<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('general_settings', function (Blueprint $table) {
            $table->string('shift_morning_lineup_notify', 5)->default('06:30')->after('rate_ot')->comment('ผลัดเช้า - เช็คยอดร่วมแถว เวลาแจ้งเตือน');
            $table->string('shift_morning_normal_notify', 5)->default('06:55')->after('shift_morning_lineup_notify')->comment('ผลัดเช้า - เช็คปฏิบัติงานปกติ เวลาแจ้งเตือน');
            $table->string('shift_morning_late_notify', 5)->default('07:01')->after('shift_morning_normal_notify')->comment('ผลัดเช้า - เช็คยอดมาสาย เวลาแจ้งเตือน');
            $table->string('shift_morning_absent_notify', 5)->default('07:06')->after('shift_morning_late_notify')->comment('ผลัดเช้า - เช็คยอดขาดงาน เวลาแจ้งเตือน');
            $table->string('shift_night_lineup_notify', 5)->default('18:30')->after('shift_morning_absent_notify')->comment('ผลัดกลางคืน - เช็คยอดร่วมแถว เวลาแจ้งเตือน');
            $table->string('shift_night_normal_notify', 5)->default('18:55')->after('shift_night_lineup_notify')->comment('ผลัดกลางคืน - เช็คปฏิบัติงานปกติ เวลาแจ้งเตือน');
            $table->string('shift_night_late_notify', 5)->default('19:01')->after('shift_night_normal_notify')->comment('ผลัดกลางคืน - เช็คยอดมาสาย เวลาแจ้งเตือน');
            $table->string('shift_night_absent_notify', 5)->default('19:06')->after('shift_night_late_notify')->comment('ผลัดกลางคืน - เช็คยอดขาดงาน เวลาแจ้งเตือน');
        });

        $this->migrateData();

        Schema::table('general_settings', function (Blueprint $table) {
            $table->dropColumn([
                'shift_morning_lineup_start', 'shift_morning_lineup_end',
                'shift_morning_normal_start', 'shift_morning_normal_end',
                'shift_morning_late_start', 'shift_morning_late_end',
                'shift_morning_absent_start', 'shift_morning_absent_end',
                'shift_night_lineup_start', 'shift_night_lineup_end',
                'shift_night_normal_start', 'shift_night_normal_end',
                'shift_night_late_start', 'shift_night_late_end',
                'shift_night_absent_start', 'shift_night_absent_end',
            ]);
        });
    }

    protected function migrateData()
    {
        $rows = \DB::table('general_settings')->get();
        foreach ($rows as $row) {
            \DB::table('general_settings')->where('id', $row->id)->update([
                'shift_morning_lineup_notify' => $row->shift_morning_lineup_start ?? '06:30',
                'shift_morning_normal_notify' => $row->shift_morning_normal_start ?? '06:55',
                'shift_morning_late_notify' => $row->shift_morning_late_start ?? '07:01',
                'shift_morning_absent_notify' => $row->shift_morning_absent_start ?? '07:06',
                'shift_night_lineup_notify' => $row->shift_night_lineup_start ?? '18:30',
                'shift_night_normal_notify' => $row->shift_night_normal_start ?? '18:55',
                'shift_night_late_notify' => $row->shift_night_late_start ?? '19:01',
                'shift_night_absent_notify' => $row->shift_night_absent_start ?? '19:06',
            ]);
        }
    }

    public function down()
    {
        Schema::table('general_settings', function (Blueprint $table) {
            $table->string('shift_morning_lineup_start', 5)->default('06:30')->after('rate_ot');
            $table->string('shift_morning_lineup_end', 5)->default('06:45')->after('shift_morning_lineup_start');
            $table->string('shift_morning_normal_start', 5)->default('06:55')->after('shift_morning_lineup_end');
            $table->string('shift_morning_normal_end', 5)->default('07:00')->after('shift_morning_normal_start');
            $table->string('shift_morning_late_start', 5)->default('07:01')->after('shift_morning_normal_end');
            $table->string('shift_morning_late_end', 5)->default('07:05')->after('shift_morning_late_start');
            $table->string('shift_morning_absent_start', 5)->default('07:06')->after('shift_morning_late_end');
            $table->string('shift_morning_absent_end', 5)->default('07:30')->after('shift_morning_absent_start');
            $table->string('shift_night_lineup_start', 5)->default('18:30')->after('shift_morning_absent_end');
            $table->string('shift_night_lineup_end', 5)->default('18:45')->after('shift_night_lineup_start');
            $table->string('shift_night_normal_start', 5)->default('18:55')->after('shift_night_lineup_end');
            $table->string('shift_night_normal_end', 5)->default('19:00')->after('shift_night_normal_start');
            $table->string('shift_night_late_start', 5)->default('19:01')->after('shift_night_normal_end');
            $table->string('shift_night_late_end', 5)->default('19:05')->after('shift_night_late_start');
            $table->string('shift_night_absent_start', 5)->default('19:06')->after('shift_night_late_end');
            $table->string('shift_night_absent_end', 5)->default('19:30')->after('shift_night_absent_start');
        });

        Schema::table('general_settings', function (Blueprint $table) {
            $table->dropColumn([
                'shift_morning_lineup_notify', 'shift_morning_normal_notify',
                'shift_morning_late_notify', 'shift_morning_absent_notify',
                'shift_night_lineup_notify', 'shift_night_normal_notify',
                'shift_night_late_notify', 'shift_night_absent_notify',
            ]);
        });
    }
};
