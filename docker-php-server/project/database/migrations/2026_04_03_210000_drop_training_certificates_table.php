<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('training_certificates');
    }

    public function down(): void
    {
        // ใบรับรองอบรมถูกถอดออกจากระบบ — ไม่สร้างตารางกลับ
    }
};
