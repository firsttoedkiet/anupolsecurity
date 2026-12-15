<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->decimal('late_fine', 12, 2)->default(0)->nullable()->after('notes')
                ->comment('ค่าปรับเข้างานสาย จาก rate_fine ใน general_settings');
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn('late_fine');
        });
    }
};
