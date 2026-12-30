<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Feedback #13 และ #14: เวลามอบหมาย เวลาบันทึกร่าง และสถานะรับงานตรวจพื้นที่ */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('site_survey_infos')) {
            Schema::table('site_survey_infos', function (Blueprint $table): void {
                if (! Schema::hasColumn('site_survey_infos', 'patrol_assigned_at')) {
                    $table->timestamp('patrol_assigned_at')->nullable()->after('patrol_user_id');
                }
                if (! Schema::hasColumn('site_survey_infos', 'patrol_draft_saved_at')) {
                    $table->timestamp('patrol_draft_saved_at')->nullable()->after('patrol_started_at');
                }
            });
            $this->backfillAcceptedSurveys();
        }

        if (Schema::hasTable('patrol_work_assignments') && ! Schema::hasColumn('patrol_work_assignments', 'accepted_at')) {
            Schema::table('patrol_work_assignments', function (Blueprint $table): void {
                $table->unsignedBigInteger('assigned_by')->nullable()->after('user_id');
                $table->timestamp('accepted_at')->nullable()->after('notes');
                $table->index(['parent_id', 'user_id', 'accepted_at'], 'pwa_parent_user_accepted_idx');
            });
        }
    }

    /**
     * การรับงานผ่านมือถือเดิมไม่บันทึกเวลา ใบที่กำลังสำรวจอยู่จึงต้องมีเวลารับงานก่อนเริ่มบังคับ
     * ไม่อย่างนั้นสายตรวจจะส่งผลไม่ได้
     */
    private function backfillAcceptedSurveys(): void
    {
        $hasLogs = Schema::hasTable('marketing_workflow_logs');
        $surveys = DB::table('site_survey_infos')->where('status', 'in_progress')->whereNull('patrol_accepted_at')
            ->get(['id', 'patrol_started_at', 'updated_at']);

        foreach ($surveys as $survey) {
            $acceptedAt = $hasLogs
                ? DB::table('marketing_workflow_logs')->where('subject_type', 'site_survey')->where('subject_id', $survey->id)
                    ->whereIn('action', ['patrol_accept', 'patrol_accept_mobile'])->max('created_at')
                : null;
            $acceptedAt = $acceptedAt ?? $survey->patrol_started_at ?? $survey->updated_at ?? now();
            DB::table('site_survey_infos')->where('id', $survey->id)->update([
                'patrol_accepted_at' => $acceptedAt,
                'patrol_started_at' => $survey->patrol_started_at ?? $acceptedAt,
            ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('patrol_work_assignments', 'accepted_at')) {
            Schema::table('patrol_work_assignments', function (Blueprint $table): void {
                $table->dropIndex('pwa_parent_user_accepted_idx');
                $table->dropColumn(['assigned_by', 'accepted_at']);
            });
        }
        if (Schema::hasColumn('site_survey_infos', 'patrol_assigned_at')) {
            Schema::table('site_survey_infos', function (Blueprint $table): void {
                $table->dropColumn(['patrol_assigned_at', 'patrol_draft_saved_at']);
            });
        }
    }
};
