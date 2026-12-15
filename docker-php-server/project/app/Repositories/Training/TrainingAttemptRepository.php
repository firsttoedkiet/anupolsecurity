<?php

namespace App\Repositories\Training;

use App\Models\Training\TrainingAttempt;
use App\Models\Training\TrainingAttemptAnswer;
use Illuminate\Database\Eloquent\Collection;

class TrainingAttemptRepository
{
    public function create(array $data): TrainingAttempt
    {
        return TrainingAttempt::query()->create($data);
    }

    public function update(TrainingAttempt $attempt, array $data): bool
    {
        return $attempt->update($data);
    }

    public function findForEnrollment(int $attemptId, int $enrollmentId): ?TrainingAttempt
    {
        return TrainingAttempt::query()
            ->where('id', $attemptId)
            ->where('training_enrollment_id', $enrollmentId)
            ->first();
    }

    /**
     * @return Collection<int, TrainingAttemptAnswer>
     */
    public function answersForAttempt(int $attemptId): Collection
    {
        return TrainingAttemptAnswer::query()
            ->where('training_attempt_id', $attemptId)
            ->with('question')
            ->get();
    }

    public function syncAnswer(array $data): TrainingAttemptAnswer
    {
        return TrainingAttemptAnswer::query()->updateOrCreate(
            [
                'training_attempt_id' => $data['training_attempt_id'],
                'training_question_id' => $data['training_question_id'],
            ],
            [
                'answer_payload' => $data['answer_payload'] ?? null,
                'points_awarded' => $data['points_awarded'] ?? null,
                'graded_at' => $data['graded_at'] ?? null,
                'graded_by' => $data['graded_by'] ?? null,
            ]
        );
    }

    public function countForEnrollment(int $enrollmentId): int
    {
        return TrainingAttempt::query()->where('training_enrollment_id', $enrollmentId)->count();
    }
}
