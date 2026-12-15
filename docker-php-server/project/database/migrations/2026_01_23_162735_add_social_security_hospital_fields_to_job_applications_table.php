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
            // เพิ่มฟิลด์โรงพยาบาลที่ 1 และ 2 สำหรับกรณีไม่มีประกันสังคม
            $table->string('social_security_hospital_1')->nullable()->after('social_security_preference');
            $table->string('social_security_hospital_2')->nullable()->after('social_security_hospital_1');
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
            $table->dropColumn([
                'social_security_hospital_1',
                'social_security_hospital_2',
            ]);
        });
    }
};
