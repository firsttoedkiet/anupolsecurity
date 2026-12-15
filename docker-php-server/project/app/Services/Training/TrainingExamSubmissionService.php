<?php

namespace App\Services\Training;

use App\Models\Training\TrainingAttempt;
use App\Models\Training\TrainingCourse;
use App\Models\Training\TrainingEnrollment;
use App\Models\Training\TrainingQuestion;
use App\Repositories\Training\TrainingAttemptRepository;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TrainingExamSubmissionService
{
    public function __construct(
        protected TrainingAttemptRepository $attemptRepository,
        protected TrainingScoringService $scoringService,
        protected TrainingExamSessionService $sessionService,
    ) {
    }

    /**
     * @param array<string, mixed> $answers keyed by question_id string or int
     */
    public function submit(
        TrainingAttempt $attempt,
        TrainingCourse $course,
        TrainingEnrollment $enrollment,
        array $answers,
        ?int $timeSpentSeconds = null
    ): TrainingAttempt {
        if ($attempt->state !== TrainingAttempt::STATE_IN_PROGRESS) {
            throw ValidationException::withMessages(['attempt' => [__('This attempt is already submitted.')]]);
        }

        $this->sessionService->enforceTimeLimit($attempt, $course);

        $questions = $this->sessionService->questionsForAttempt($attempt)->keyBy('id');
        $answersByQid = [];
        foreach ($answers as $key => $val) {
            $answersByQid[(int) $key] = $val;
        }

        return DB::transaction(function () use ($attempt, $course, $enrollment, $questions, $answersByQid, $timeSpentSeconds) {
            $questionsKeyed = $questions->keyBy('id')->all();
            $scoreResult = $this->scoringService->scoreAttempt($attempt, $answersByQid, $questionsKeyed);

            foreach ($questions as $qid => $question) {
                $detail = $scoreResult['details'][$qid] ?? null;
                $payload = $answersByQid[$qid] ?? null;
                $normalized = $this->normalizePayloadForStorage($question, $payload);

                $points = null;
                $pending = $detail['pending_manual'] ?? false;
                if (!$pending) {
                    $points = $detail['points'] ?? 0;
                }

                $this->attemptRepository->syncAnswer([
                    'training_attempt_id' => $attempt->id,
                    'training_question_id' => $qid,
                    'answer_payload' => $normalized,
                    'points_awarded' => $points,
                    'graded_at' => $pending ? null : Carbon::now(),
                    'graded_by' => null,
                ]);
            }

            $pendingManual = $scoreResult['pending_manual'];
            $submittedAt = Carbon::now();

            $timeSpent = $timeSpentSeconds;
            if ($timeSpent === null && $attempt->started_at) {
                $timeSpent = $submittedAt->diffInSeconds($attempt->started_at);
            }

            $passed = null;
            $state = TrainingAttempt::STATE_SUBMITTED;
            if ($pendingManual) {
                $state = TrainingAttempt::STATE_PENDING_MANUAL;
            } else {
                $state = TrainingAttempt::STATE_GRADED;
                $passed = ((float) $scoreResult['percent']) >= (float) $course->passing_score;
            }

            $this->attemptRepository->update($attempt, [
                'submitted_at' => $submittedAt,
                'time_spent_seconds' => $timeSpent,
                'score_awarded' => $scoreResult['points_awarded'],
                'score_max' => $scoreResult['points_max'],
                'score_percent' => $pendingManual ? null : $scoreResult['percent'],
                'passed' => $passed,
                'state' => $state,
            ]);

            $attempt = $attempt->fresh();

            if (!$pendingManual) {
                $this->updateEnrollmentAfterGraded($enrollment, $course, $attempt);
            } else {
                $enrollment->update(['status' => TrainingEnrollment::STATUS_IN_PROGRESS]);
            }

            return $attempt;
        });
    }

    protected function updateEnrollmentAfterGraded(
        TrainingEnrollment $enrollment,
        TrainingCourse $course,
        TrainingAttempt $attempt
    ): void {
        $status = $attempt->passed
            ? TrainingEnrollment::STATUS_PASSED
            : TrainingEnrollment::STATUS_FAILED;

        $enrollment->update([
            'status' => $status,
            'last_attempt_id' => $attempt->id,
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function normalizePayloadForStorage(TrainingQuestion $question, mixed $payload): ?array
    {
        if ($payload === null) {
            return null;
        }

        if ($question->type === TrainingQuestion::TYPE_TEXT) {
            $text = is_array($payload) ? ($payload['text'] ?? '') : (string) $payload;

            return ['text' => is_string($text) ? $text : ''];
        }

        if (in_array($question->type, [TrainingQuestion::TYPE_MULTIPLE_CHOICE, TrainingQuestion::TYPE_TRUE_FALSE], true)) {
            $id = is_array($payload) ? (int) ($payload['option_id'] ?? 0) : (int) $payload;

            return ['option_id' => $id];
        }

        if ($question->type === TrainingQuestion::TYPE_MULTIPLE_SELECT) {
            $ids = is_array($payload) ? ($payload['option_ids'] ?? []) : [];

            return ['option_ids' => array_map('intval', (array) $ids)];
        }

        return is_array($payload) ? $payload : ['value' => $payload];
    }
}
