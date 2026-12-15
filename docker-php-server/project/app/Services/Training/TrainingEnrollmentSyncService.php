<?php

namespace App\Services\Training;

use App\Models\Training\TrainingAssignment;
use App\Models\Training\TrainingCourse;
use App\Models\Training\TrainingEnrollment;
use App\Repositories\Training\TrainingEnrollmentRepository;
use Carbon\Carbon;

class TrainingEnrollmentSyncService
{
    public function __construct(
        protected TrainingAssignmentResolverService $resolver,
        protected TrainingEnrollmentRepository $enrollmentRepository
    ) {
    }

    public function syncEnrollmentsForCourse(TrainingCourse $course, ?TrainingAssignment $assignment = null): void
    {
        $assignment = $assignment ?? $course->assignment;
        if ($assignment === null) {
            return;
        }

        $parentId = (int) $course->parent_id;
        $userIds = $this->resolver->resolveUserIds($assignment, $parentId);
        $period = $this->currentRecurrencePeriod($course);
        $expiresAt = $this->computeExpiresAt($course);

        foreach ($userIds as $userId) {
            $this->enrollmentRepository->firstOrCreateEnrollment([
                'parent_id' => $parentId,
                'user_id' => (int) $userId,
                'training_course_id' => $course->id,
                'recurrence_period' => $period,
                'status' => TrainingEnrollment::STATUS_NOT_STARTED,
                'expires_at' => $expiresAt,
            ]);
        }
    }

    public function currentRecurrencePeriod(TrainingCourse $course): string
    {
        if ($course->recurrence === TrainingCourse::RECURRENCE_ONCE) {
            return '';
        }
        $now = Carbon::now();
        if ($course->recurrence === TrainingCourse::RECURRENCE_MONTHLY) {
            return $now->format('Y-m');
        }
        if ($course->recurrence === TrainingCourse::RECURRENCE_YEARLY) {
            return $now->format('Y');
        }

        return '';
    }

    public function computeExpiresAt(TrainingCourse $course): ?Carbon
    {
        if ($course->training_expires_after_days === null) {
            return $course->available_until;
        }

        return Carbon::now()->addDays((int) $course->training_expires_after_days)->endOfDay();
    }
}
