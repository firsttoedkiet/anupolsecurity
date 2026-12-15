<?php

namespace App\Services\Training;

use App\Repositories\Training\TrainingEnrollmentRepository;

class TrainingReportService
{
    public function __construct(
        protected TrainingEnrollmentRepository $enrollmentRepository
    ) {
    }

    /**
     * @return array{stats: object, average_score: float|null}
     */
    public function dashboard(int $parentId, ?int $courseId = null): array
    {
        return [
            'stats' => $this->enrollmentRepository->aggregateStats($parentId, $courseId),
            'average_score' => $this->enrollmentRepository->averageScorePercent($parentId, $courseId),
        ];
    }
}
