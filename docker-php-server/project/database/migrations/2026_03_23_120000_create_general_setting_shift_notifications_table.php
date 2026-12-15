<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('general_setting_shift_notifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->comment('owner/tenant id');
            $table->unsignedBigInteger('duty_time_id')->comment('FK duty_times.id');
            $table->string('lineup_notify', 5)->default('06:30')->comment('เวลาแจ้งเตือนเช็คยอดร่วมแถว');
            $table->string('normal_notify', 5)->default('06:55')->comment('เวลาแจ้งเตือนเช็คปฏิบัติงานปกติ');
            $table->string('late_notify', 5)->default('07:06')->comment('เวลาแจ้งเตือนเช็คยอดมาสาย');
            $table->string('absent_notify', 5)->default('07:06')->comment('เวลาแจ้งเตือนเช็คยอดขาดงาน');
            $table->timestamps();

            $table->unique(['parent_id', 'duty_time_id'], 'gs_shift_notify_parent_duty_unique');
            $table->foreign('duty_time_id')->references('id')->on('duty_times')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('general_setting_shift_notifications');
    }
};
