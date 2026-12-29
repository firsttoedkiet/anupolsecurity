<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * TOR SYS-17: "ประเภทบัญชี" เป็นรายการตัวเลือกกลาง (JSON บน general_settings)
     * และให้ฟอร์มค่าใช้จ่ายใช้เลือกได้ (คอลัมน์ expenses.account_type เก็บ value)
     */
    public function up(): void
    {
        if (Schema::hasTable('general_settings') && ! Schema::hasColumn('general_settings', 'account_types')) {
            DB::statement("ALTER TABLE general_settings ADD COLUMN account_types TEXT NULL COMMENT 'JSON [{value,label}] ประเภทบัญชีตั้งเอง (ว่าง=default)'");
        }

        if (Schema::hasTable('expenses') && ! Schema::hasColumn('expenses', 'account_type')) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->string('account_type', 40)->nullable()->after('title');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('expenses') && Schema::hasColumn('expenses', 'account_type')) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->dropColumn('account_type');
            });
        }

        if (Schema::hasTable('general_settings') && Schema::hasColumn('general_settings', 'account_types')) {
            DB::statement('ALTER TABLE general_settings DROP COLUMN account_types');
        }
    }
};
