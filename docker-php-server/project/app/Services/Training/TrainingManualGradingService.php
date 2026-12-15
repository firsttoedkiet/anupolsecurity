<?php

namespace App\Services\Training;

use App\Models\Training\TrainingAttempt;
use App\Models\Training\TrainingAttemptAnswer;
use App\Models\Training\TrainingCourse;
use App\Models\Training\TrainingEnrollment;
use App\Models\Training\TrainingQuestion;
use App\Repositories\Training\TrainingAttemptRepository;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class TrainingManualGradingService
{
    public function __construct(
        protected TrainingAttemptRepository $attemptRepository,
    ) {
    }

    /**
     * @param array<int, float> $pointsByQuestionId
     */
    public function applyManualScores(
        TrainingAttempt $attempt,
        TrainingCourse $course,
        TrainingEnrollment $enrollment,
        int $graderId,
        array $pointsByQuestionId
    ): TrainingAttempt {
        return DB::transaction(function () use ($attempt, $course, $enrollment, $graderId, $pointsByQuestionId) {
            $answers = $this->attemptRepository->answersForAttempt($attempt->id)->keyBy('training_question_id');

            foreach ($pointsByQuestionId as $qid => $points) {
                $qid = (int) $qid;
                $answer = $answers->get($qid);
                if ($answer === null) {
                    continue;
                }
                $question = TrainingQuestion::query()->find($qid);
                if ($question === null || $question->text_grading_mode !== TrainingQuestion::TEXT_GRADING_MANUAL) {
                    continue;
                }
                $max = (float) $question->points;
                $p = min($max, max(0, (float) $points));

                $answer->update([
                    'points_awarded' => $p,
                    'graded_at' => Carbon::now(),
                    'graded_by' => $graderId,
                ]);
            }

            return $this->recalculateAttempt($attempt, $course, $enrollment);
        });
    }

    protected function recalculateAttempt(
        TrainingAttempt $attempt,
        TrainingCourse $course,
        TrainingEnrollment $enrollment
    ): TrainingAttempt {
        $answers = $this->attemptRepository->answersForAttempt($attempt->id);
        $questions = TrainingQuestion::query()
            ->whereIn('id', $answers->pluck('training_question_id'))
            ->get()
            ->keyBy('id');

        $awarded = 0.0;
        $max = 0.0;
        $pending = false;

        foreach ($answers as $a) {
            $q = $questions->get($a->training_question_id);
            if ($q === null) {
                continue;
            }
            $max += (float) $q->points;
            if ($a->points_awarded === null) {
                $pending = true;
            } else {
                $awarded += (float) $a->points_awarded;
            }
        }

        $percent = $max > 0 ? round(($awarded / $max) * 100, 2) : 0.0;

        if ($pending) {
            $this->attemptRepository->update($attempt, [
                'score_awarded' => null,
                'score_max' => $max,
                'score_percent' => null,
                'passed' => null,
                'state' => TrainingAttempt::STATE_PENDING_MANUAL,
            ]);

            return $attempt->fresh();
        }

        $passed = $percent >= (float) $course->passing_score;
        $this->attemptRepository->update($attempt, [
            'score_awarded' => $awarded,
            'score_max' => $max,
            'score_percent' => $percent,
            'passed' => $passed,
            'state' => TrainingAttempt::STATE_GRADED,
        ]);

        $attempt = $attempt->fresh();

        $enrollment->update([
            'status' => $passed ? TrainingEnrollment::STATUS_PASSED : TrainingEnrollment::STATUS_FAILED,
            'last_attempt_id' => $attempt->id,
        ]);

        return $attempt;
    }
}
