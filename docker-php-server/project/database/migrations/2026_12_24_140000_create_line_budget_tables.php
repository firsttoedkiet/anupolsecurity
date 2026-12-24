<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * LINE budget (TOR SYS-15): เพดานโควตารายเดือน, ตัวนับ usage,
     * เตือน 80/100% และ stop gate + ความรุนแรงของ notification ใน inbox.
     * Guarded — รันซ้ำได้ปลอดภัย.
     */
    public function up(): void
    {
        if (! Schema::hasTable('line_message_logs')) {
            Schema::create('line_message_logs', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('parent_id')->nullable();
                $table->string('channel', 30);      // guard_bot | main_oa
                $table->string('source', 60)->nullable(); // leave / incident / scheduler ...
                $table->unsignedInteger('recipients')->default(0);
                $table->boolean('blocked')->default(false); // ถูกบล็อกโดย stop gate
                $table->timestamps();

                $table->index(['parent_id', 'created_at'], 'lml_parent_created_index');
                $table->index(['channel', 'created_at'], 'lml_channel_created_index');
            });
        }

        if (! Schema::hasTable('line_budgets')) {
            Schema::create('line_budgets', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('parent_id');
                $table->unsignedInteger('monthly_limit');
                $table->unsignedTinyInteger('warn_percent')->default(80);
                $table->boolean('is_active')->default(true);
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();

                $table->unique('parent_id');
            });
        }

        if (Schema::hasTable('user_notifications') && ! Schema::hasColumn('user_notifications', 'severity')) {
            Schema::table('user_notifications', function (Blueprint $table): void {
                $table->string('severity', 10)->default('info')->after('type'); // info | warn | critical
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('line_budgets');
        Schema::dropIfExists('line_message_logs');

        if (Schema::hasTable('user_notifications') && Schema::hasColumn('user_notifications', 'severity')) {
            Schema::table('user_notifications', function (Blueprint $table): void {
                $table->dropColumn('severity');
            });
        }
    }
};
