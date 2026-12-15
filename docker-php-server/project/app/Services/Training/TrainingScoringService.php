<?php

namespace App\Services\Training;

use App\Models\Training\TrainingAttempt;
use App\Models\Training\TrainingQuestion;
use App\Models\Training\TrainingQuestionOption;
use Illuminate\Support\Arr;

class TrainingScoringService
{
    /**
     * @param array<int, array<string, mixed>> $answersByQuestionId question_id => answer_payload from client
     * @param array<int, TrainingQuestion> $questions keyed by id (only questions in this attempt)
     * @return array{points_awarded: float, points_max: float, pending_manual: bool, details: array<int, array<string, mixed>>}
     */
    public function scoreAttempt(
        TrainingAttempt $attempt,
        array $answersByQuestionId,
        array $questions
    ): array {
        $pointsAwarded = 0.0;
        $pointsMax = 0.0;
        $pendingManual = false;
        $details = [];

        foreach ($questions as $qid => $question) {
            $pointsMax += (float) $question->points;
            $payload = $answersByQuestionId[$qid] ?? null;

            $result = $this->scoreQuestion($question, $payload);
            $details[$qid] = $result;

            if ($result['pending_manual']) {
                $pendingManual = true;
                continue;
            }

            $pointsAwarded += (float) $result['points'];
        }

        $percent = $pointsMax > 0 ? round(($pointsAwarded / $pointsMax) * 100, 2) : 0.0;

        return [
            'points_awarded' => $pointsAwarded,
            'points_max' => $pointsMax,
            'percent' => $percent,
            'pending_manual' => $pendingManual,
            'details' => $details,
        ];
    }

    /**
     * @return array{points: float, pending_manual: bool, correct: bool|null}
     */
    public function scoreQuestion(TrainingQuestion $question, mixed $payload): array
    {
        $type = $question->type;

        if ($type === TrainingQuestion::TYPE_TEXT) {
            $mode = $question->text_grading_mode;
            if ($mode === TrainingQuestion::TEXT_GRADING_MANUAL) {
                return ['points' => 0.0, 'pending_manual' => true, 'correct' => null];
            }

            return $this->scoreTextAuto($question, $payload);
        }

        if ($type === TrainingQuestion::TYPE_MULTIPLE_CHOICE || $type === TrainingQuestion::TYPE_TRUE_FALSE) {
            $optionId = is_array($payload) ? (int) ($payload['option_id'] ?? 0) : (int) $payload;
            $opt = $optionId > 0
                ? TrainingQuestionOption::query()->where('training_question_id', $question->id)->where('id', $optionId)->first()
                : null;
            $ok = $opt && $opt->is_correct;

            return [
                'points' => $ok ? (float) $question->points : 0.0,
                'pending_manual' => false,
                'correct' => $ok,
            ];
        }

        if ($type === TrainingQuestion::TYPE_MULTIPLE_SELECT) {
            $ids = [];
            if (is_array($payload)) {
                $ids = array_map('intval', Arr::wrap($payload['option_ids'] ?? []));
            }
            $correctIds = $question->options()->where('is_correct', true)->pluck('id')->sort()->values()->all();
            sort($ids);
            $ok = $correctIds === $ids;

            return [
                'points' => $ok ? (float) $question->points : 0.0,
                'pending_manual' => false,
                'correct' => $ok,
            ];
        }

        return ['points' => 0.0, 'pending_manual' => false, 'correct' => false];
    }

    /**
     * @return array{points: float, pending_manual: bool, correct: bool|null}
     */
    protected function scoreTextAuto(TrainingQuestion $question, mixed $payload): array
    {
        $text = '';
        if (is_array($payload)) {
            $text = (string) ($payload['text'] ?? '');
        } elseif (is_string($payload)) {
            $text = $payload;
        }

        $expected = (string) ($question->correct_answer ?? '');
        $a = $question->case_sensitive ? trim($text) : mb_strtolower(trim($text));
        $b = $question->case_sensitive ? trim($expected) : mb_strtolower(trim($expected));

        $ok = $a !== '' && $a === $b;

        return [
            'points' => $ok ? (float) $question->points : 0.0,
            'pending_manual' => false,
            'correct' => $ok,
        ];
    }
}
