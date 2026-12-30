<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** ข้อ #17: เก็บฉบับที่อนุมัติเดิมไว้เป็นหลักฐาน ตารางเดิมมีแค่เหตุผลกับผู้ทำ */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('document_revisions', 'snapshot')) {
            Schema::table('document_revisions', function (Blueprint $table) {
                $table->longText('snapshot')->nullable()->after('reason');
                $table->string('snapshot_pdf_path')->nullable()->after('snapshot');
            });
        }
    }

    public function down(): void
    {
        // ไม่ถอยโครงสร้าง เพื่อไม่ให้หลักฐานฉบับเดิมหาย
    }
};
