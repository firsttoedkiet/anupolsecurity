<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * ลบคอลัมน์ชื่อผู้ลงนาม — ใช้เฉพาะไฟล์ลายเซ็น (signature pad) แทน
     */
    public function up(): void
    {
        if (! Schema::hasTable('abnormal_incident_reports')) {
            return;
        }
        Schema::table('abnormal_incident_reports', function (Blueprint $table) {
            $columns = [
                'reporter_sign_name',
                'supervisor_sign_name',
                'security_admin_sign_name',
                'management_sign_name',
            ];
            foreach ($columns as $col) {
                if (Schema::hasColumn('abnormal_incident_reports', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('abnormal_incident_reports')) {
            return;
        }
        Schema::table('abnormal_incident_reports', function (Blueprint $table) {
            $table->string('reporter_sign_name', 255)->nullable();
            $table->string('supervisor_sign_name', 255)->nullable();
            $table->string('security_admin_sign_name', 255)->nullable();
            $table->string('management_sign_name', 255)->nullable();
        });
    }
};
