<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * TOR SYS-06: พื้นฐาน async export — ไฟล์ Excel สร้างใน queue แทนที่จะ block request
     * รันซ้ำได้ (guarded)
     */
    public function up(): void
    {
        if (! Schema::hasTable('export_jobs')) {
            Schema::create('export_jobs', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('parent_id')->nullable();
                $table->unsignedBigInteger('user_id');
                $table->string('module', 64);
                $table->json('filters')->nullable();
                $table->string('status', 20)->default('pending'); // pending|processing|done|failed
                $table->string('file_path', 500)->nullable();
                $table->string('file_name', 255)->nullable();
                $table->text('error')->nullable();
                $table->timestamp('finished_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'created_at'], 'export_jobs_user_idx');
                $table->index(['status'], 'export_jobs_status_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('export_jobs');
    }
};
