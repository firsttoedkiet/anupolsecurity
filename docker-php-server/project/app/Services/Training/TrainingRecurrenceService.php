<?php

namespace App\Services\Training;

use App\Models\Training\TrainingCourse;
use App\Models\Training\TrainingEnrollment;
use Carbon\Carbon;

class TrainingRecurrenceService
{
    public function __construct(
        protected TrainingEnrollmentSyncService $enrollmentSync
    ) {
    }

    /**
     * สร้าง enrollment รอบปัจจุบันสำหรับ course ที่ recurrence ไม่ใช่ once
     */
    public function ensureCurrentPeriodEnrollments(): int
    {
        $count = 0;
        $courses = TrainingCourse::query()
            ->where('status', TrainingCourse::STATUS_PUBLISHED)
            ->where('recurrence', '!=', TrainingCourse::RECURRENCE_ONCE)
            ->get();

        foreach ($courses as $course) {
            $this->enrollmentSync->syncEnrollmentsForCourse($course);
            $count++;
        }

        return $count;
    }

    public function markExpiredEnrollments(): int
    {
        $n = 0;
        $now = Carbon::now();

        TrainingEnrollment::query()
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', $now)
            ->whereNotIn('status', [
                TrainingEnrollment::STATUS_EXPIRED,
                TrainingEnrollment::STATUS_PASSED,
            ])
            ->chunkById(500, function ($rows) use (&$n) {
                foreach ($rows as $e) {
                    $e->update(['status' => TrainingEnrollment::STATUS_EXPIRED]);
                    $n++;
                }
            });

        return $n;
    }
}
