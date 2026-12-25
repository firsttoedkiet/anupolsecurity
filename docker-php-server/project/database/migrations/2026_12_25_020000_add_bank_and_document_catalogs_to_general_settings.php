<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * TOR SYS-17: catalog ธนาคาร + ประเภทเอกสาร ตั้งค่าราย tenant (JSON, NULL = default)
     */
    public function up(): void
    {
        if (Schema::hasTable('general_settings')) {
            if (! Schema::hasColumn('general_settings', 'banks')) {
                DB::statement("ALTER TABLE general_settings ADD COLUMN banks TEXT NULL COMMENT 'JSON [\"ธนาคาร...\",..] รายการธนาคารตั้งเอง (ว่าง=default)'");
            }
            if (! Schema::hasColumn('general_settings', 'document_types')) {
                DB::statement("ALTER TABLE general_settings ADD COLUMN document_types TEXT NULL COMMENT 'JSON [{value,label}] ประเภทเอกสารตั้งเอง (ว่าง=default)'");
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('general_settings')) {
            foreach (['banks', 'document_types'] as $col) {
                if (Schema::hasColumn('general_settings', $col)) {
                    DB::statement("ALTER TABLE general_settings DROP COLUMN {$col}");
                }
            }
        }
    }
};
