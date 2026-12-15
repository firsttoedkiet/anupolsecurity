<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('general_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->unique()->comment('owner/tenant id');

            $table->decimal('rate_fine', 12, 2)->default(0)->comment('ค่าปรับ');
            $table->decimal('rate_hourly', 12, 2)->default(0)->comment('ค่าแรงรายชั่วโมง');
            $table->decimal('rate_ot', 12, 2)->default(0)->comment('ค่า OT');

            $table->string('shift_morning_lineup_start', 5)->default('06:30')->comment('ผลัดเช้า - เช็คยอดร่วมแถว เริ่ม');
            $table->string('shift_morning_lineup_end', 5)->default('06:45')->comment('ผลัดเช้า - เช็คยอดร่วมแถว สิ้นสุด');
            $table->string('shift_morning_normal_start', 5)->default('06:55')->comment('ผลัดเช้า - เช็คปฏิบัติงานปกติ เริ่ม');
            $table->string('shift_morning_normal_end', 5)->default('07:00')->comment('ผลัดเช้า - เช็คปฏิบัติงานปกติ สิ้นสุด');
            $table->string('shift_morning_late_start', 5)->default('07:01')->comment('ผลัดเช้า - เช็คยอดมาสาย เริ่ม');
            $table->string('shift_morning_late_end', 5)->default('07:05')->comment('ผลัดเช้า - เช็คยอดมาสาย สิ้นสุด');
            $table->string('shift_morning_absent_start', 5)->default('07:06')->comment('ผลัดเช้า - เช็คยอดขาดงาน เริ่ม');
            $table->string('shift_morning_absent_end', 5)->default('07:30')->comment('ผลัดเช้า - เช็คยอดขาดงาน สิ้นสุด');

            $table->string('shift_night_lineup_start', 5)->default('18:30')->comment('ผลัดกลางคืน - เช็คยอดร่วมแถว เริ่ม');
            $table->string('shift_night_lineup_end', 5)->default('18:45')->comment('ผลัดกลางคืน - เช็คยอดร่วมแถว สิ้นสุด');
            $table->string('shift_night_normal_start', 5)->default('18:55')->comment('ผลัดกลางคืน - เช็คปฏิบัติงานปกติ เริ่ม');
            $table->string('shift_night_normal_end', 5)->default('19:00')->comment('ผลัดกลางคืน - เช็คปฏิบัติงานปกติ สิ้นสุด');
            $table->string('shift_night_late_start', 5)->default('19:01')->comment('ผลัดกลางคืน - เช็คยอดมาสาย เริ่ม');
            $table->string('shift_night_late_end', 5)->default('19:05')->comment('ผลัดกลางคืน - เช็คยอดมาสาย สิ้นสุด');
            $table->string('shift_night_absent_start', 5)->default('19:06')->comment('ผลัดกลางคืน - เช็คยอดขาดงาน เริ่ม');
            $table->string('shift_night_absent_end', 5)->default('19:30')->comment('ผลัดกลางคืน - เช็คยอดขาดงาน สิ้นสุด');

            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('general_settings');
    }
};
