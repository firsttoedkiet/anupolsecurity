<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * TOR SYS-12: ประวัติเวอร์ชันไฟล์แนบ และประวัติการเข้าถึงไฟล์รายไฟล์ (document center)
     */
    public function up(): void
    {
        if (! Schema::hasTable('document_file_versions')) {
            Schema::create('document_file_versions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('parent_id')->default(0);
                $table->string('module_key', 80);
                $table->unsignedBigInteger('record_id');
                $table->string('file_col', 80);
                $table->string('file_path', 500)->nullable()->comment('สำเนาเวอร์ชันเก่าในโฟลเดอร์ document-versions (null = คัดลอกไม่สำเร็จ)');
                $table->string('original_path', 500)->comment('พาธเดิมก่อนถูกแทนที่');
                $table->string('file_name', 255)->nullable();
                $table->unsignedBigInteger('size_bytes')->nullable();
                $table->unsignedBigInteger('replaced_by')->nullable();
                $table->timestamp('replaced_at')->nullable();
                $table->timestamps();

                $table->index(['parent_id', 'module_key', 'record_id', 'file_col'], 'document_file_versions_doc_idx');
            });
        }

        if (! Schema::hasTable('document_access_logs')) {
            Schema::create('document_access_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('parent_id')->default(0);
                $table->string('module_key', 80);
                $table->unsignedBigInteger('record_id');
                $table->string('file_col', 80);
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('action', 20)->default('download');
                $table->string('ip', 45)->nullable();
                $table->timestamps();

                $table->index(['parent_id', 'module_key', 'record_id', 'file_col'], 'document_access_logs_doc_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('document_access_logs');
        Schema::dropIfExists('document_file_versions');
    }
};
