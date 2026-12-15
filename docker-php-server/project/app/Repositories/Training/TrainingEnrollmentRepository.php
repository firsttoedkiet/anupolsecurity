<?php

namespace App\Repositories\Training;

use App\Models\Training\TrainingAttempt;
use App\Models\Training\TrainingCourse;
use App\Models\Training\TrainingEnrollment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class TrainingEnrollmentRepository
{
    public function findForUserCoursePeriod(
        int $parentId,
        int $userId,
        int $courseId,
        string $recurrencePeriod = ''
    ): ?TrainingEnrollment {
        return TrainingEnrollment::query()
            ->where('parent_id', $parentId)
            ->where('user_id', $userId)
            ->where('training_course_id', $courseId)
            ->where('recurrence_period', $recurrencePeriod)
            ->withCount('attempts')
            ->first();
    }

    public function firstOrCreateEnrollment(array $attributes): TrainingEnrollment
    {
        return TrainingEnrollment::query()->firstOrCreate(
            [
                'parent_id' => $attributes['parent_id'],
                'user_id' => $attributes['user_id'],
                'training_course_id' => $attributes['training_course_id'],
                'recurrence_period' => $attributes['recurrence_period'] ?? '',
            ],
            [
                'status' => $attributes['status'] ?? TrainingEnrollment::STATUS_NOT_STARTED,
                'expires_at' => $attributes['expires_at'] ?? null,
                'content_progress' => $attributes['content_progress'] ?? null,
            ]
        );
    }

    public function update(TrainingEnrollment $enrollment, array $data): bool
    {
        return $enrollment->update($data);
    }

    /**
     * @return Collection<int, TrainingEnrollment>
     */
    public function forUser(int $parentId, int $userId, ?string $status = null): Collection
    {
        $q = TrainingEnrollment::query()
            ->where('parent_id', $parentId)
            ->where('user_id', $userId)
            ->whereHas('course', function ($cq) {
                $cq->where('status', TrainingCourse::STATUS_PUBLISHED);
            })
            ->with(['course'])
            ->withCount('attempts');

        if ($status !== null && $status !== '') {
            $q->where('status', $status);
        }

        return $q->orderByDesc('updated_at')->get();
    }

    public function paginateForReport(
        int $parentId,
        array $filters,
        int $perPage = 25
    ): LengthAwarePaginator {
        $q = TrainingEnrollment::query()
            ->where('training_enrollments.parent_id', $parentId)
            ->with(['course', 'user'])
            ->orderByDesc('training_enrollments.id');

        if (!empty($filters['training_course_id'])) {
            $q->where('training_enrollments.training_course_id', (int) $filters['training_course_id']);
        }
        if (!empty($filters['status'])) {
            $q->where('training_enrollments.status', $filters['status']);
        }
        if (!empty($filters['date_from'])) {
            $q->whereDate('training_enrollments.updated_at', '>=', $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $q->whereDate('training_enrollments.updated_at', '<=', $filters['date_to']);
        }
        if (!empty($filters['user_ids']) && is_array($filters['user_ids'])) {
            $q->whereIn('training_enrollments.user_id', $filters['user_ids']);
        }

        return $q->paginate($perPage);
    }

    /**
     * @param array<int> $enrollmentIds
     * @return array<int, int> training_enrollment_id => training_attempt_id (latest pending manual per enrollment)
     */
    public function pendingManualAttemptIdsByEnrollmentIds(int $parentId, array $enrollmentIds): array
    {
        $enrollmentIds = array_values(array_unique(array_filter(array_map('intval', $enrollmentIds))));
        if ($enrollmentIds === []) {
            return [];
        }

        $rows = TrainingAttempt::query()
            ->join('training_enrollments', 'training_attempts.training_enrollment_id', '=', 'training_enrollments.id')
            ->where('training_enrollments.parent_id', $parentId)
            ->whereIn('training_attempts.training_enrollment_id', $enrollmentIds)
            ->where('training_attempts.state', TrainingAttempt::STATE_PENDING_MANUAL)
            ->orderByDesc('training_attempts.id')
            ->select(['training_attempts.id', 'training_attempts.training_enrollment_id'])
            ->get();

        $map = [];
        foreach ($rows as $row) {
            $eid = (int) $row->training_enrollment_id;
            if (! isset($map[$eid])) {
                $map[$eid] = (int) $row->id;
            }
        }

        return $map;
    }

    public function aggregateStats(int $parentId, ?int $courseId = null): object
    {
        $q = TrainingEnrollment::query()->where('parent_id', $parentId);
        if ($courseId !== null) {
            $q->where('training_course_id', $courseId);
        }

        return (object) [
            'total' => (clone $q)->count(),
            'passed' => (clone $q)->where('status', TrainingEnrollment::STATUS_PASSED)->count(),
            'failed' => (clone $q)->where('status', TrainingEnrollment::STATUS_FAILED)->count(),
            'not_started' => (clone $q)->where('status', TrainingEnrollment::STATUS_NOT_STARTED)->count(),
            'in_progress' => (clone $q)->where('status', TrainingEnrollment::STATUS_IN_PROGRESS)->count(),
        ];
    }

    public function averageScorePercent(int $parentId, ?int $courseId = null): ?float
    {
        $sub = DB::table('training_attempts')
            ->join('training_enrollments', 'training_attempts.training_enrollment_id', '=', 'training_enrollments.id')
            ->where('training_enrollments.parent_id', $parentId)
            ->whereNotNull('training_attempts.score_percent')
            ->where('training_attempts.state', '!=', \App\Models\Training\TrainingAttempt::STATE_IN_PROGRESS);

        if ($courseId !== null) {
            $sub->where('training_enrollments.training_course_id', $courseId);
        }

        $row = $sub->selectRaw('AVG(training_attempts.score_percent) as avg_score')->first();

        return $row && $row->avg_score !== null ? (float) $row->avg_score : null;
    }
}
