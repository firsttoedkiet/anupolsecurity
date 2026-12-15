<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * ผูกรปภ. กับใบสมัครงาน (กรณีสร้างจากการอนุมัติใบสมัคร)
     */
    public function up(): void
    {
        Schema::table('guards', function (Blueprint $table) {
            $table->unsignedBigInteger('job_application_id')->nullable()->after('user_id');
            $table->foreign('job_application_id')->references('id')->on('job_applications')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('guards', function (Blueprint $table) {
            $table->dropForeign(['job_application_id']);
            $table->dropColumn('job_application_id');
        });
    }
};
