<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('job_applications', function (Blueprint $table) {
            // ลบฟิลด์ work_experience (text) ที่ไม่ได้ใช้งานแล้ว
            // ตอนนี้ใช้ work_experiences (JSON) แทน
            if (Schema::hasColumn('job_applications', 'work_experience')) {
                $table->dropColumn('work_experience');
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('job_applications', function (Blueprint $table) {
            // Restore field if needed
            $table->text('work_experience')->nullable()->after('education_province');
        });
    }
};
