<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Feedback #30: หลักฐานการส่ง LINE รายข้อความ และตั้งค่าแจ้งผู้บริหาร */
return new class extends Migration
{
    private const LOG_COLUMNS = ['category', 'related_type', 'related_id', 'dedupe_key', 'status', 'error_message'];

    public function up(): void
    {
        if (Schema::hasTable('line_message_logs') && ! Schema::hasColumn('line_message_logs', 'dedupe_key')) {
            Schema::table('line_message_logs', function (Blueprint $table): void {
                $table->string('category', 50)->nullable()->after('source');
                $table->string('related_type', 60)->nullable()->after('category');
                $table->unsignedBigInteger('related_id')->nullable()->after('related_type');
                $table->string('dedupe_key', 120)->nullable()->after('related_id');
                $table->string('status', 20)->default('sent')->after('blocked');
                $table->string('error_message', 255)->nullable()->after('status');
                $table->index(['parent_id', 'dedupe_key', 'created_at'], 'lml_dedupe_idx');
            });
            DB::table('line_message_logs')->where('blocked', 1)->where('source', 'like', '%:below-minimum')->update(['status' => 'blocked_level']);
            DB::table('line_message_logs')->where('blocked', 1)->where('status', 'sent')->update(['status' => 'blocked_budget']);
        }

        if (Schema::hasTable('general_settings') && ! Schema::hasColumn('general_settings', 'executive_line_alert_config')) {
            Schema::table('general_settings', function (Blueprint $table): void {
                $table->text('executive_line_alert_config')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('line_message_logs', 'dedupe_key')) {
            Schema::table('line_message_logs', function (Blueprint $table): void {
                $table->dropIndex('lml_dedupe_idx');
                $table->dropColumn(self::LOG_COLUMNS);
            });
        }
        if (Schema::hasColumn('general_settings', 'executive_line_alert_config')) {
            Schema::table('general_settings', fn (Blueprint $table) => $table->dropColumn('executive_line_alert_config'));
        }
    }
};
