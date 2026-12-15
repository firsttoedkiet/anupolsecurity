<?php

namespace App\Services\Training;

use App\Models\Training\TrainingAttempt;
use App\Models\Training\TrainingCourse;
use App\Models\Training\TrainingEnrollment;
use App\Models\Training\TrainingQuestion;
use App\Models\Training\TrainingQuestionOption;
use App\Repositories\Training\TrainingAttemptRepository;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class TrainingExamSessionService
{
    public function __construct(
        protected TrainingAttemptRepository $attemptRepository
    ) {
    }

    public function startAttempt(
        TrainingCourse $course,
        TrainingEnrollment $enrollment
    ): TrainingAttempt {
        $existing = TrainingAttempt::query()
            ->where('training_enrollment_id', $enrollment->id)
            ->where('state', TrainingAttempt::STATE_IN_PROGRESS)
            ->orderByDesc('id')
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $this->assertCanStart($course, $enrollment);

        $attemptNo = $this->attemptRepository->countForEnrollment($enrollment->id) + 1;

        $questions = $this->loadQuestionsForExam($course);
        $snapshot = $this->buildSnapshot($course, $questions);

        $attempt = $this->attemptRepository->create([
            'training_enrollment_id' => $enrollment->id,
            'attempt_no' => $attemptNo,
            'started_at' => Carbon::now(),
            'state' => TrainingAttempt::STATE_IN_PROGRESS,
            'snapshot' => $snapshot,
        ]);

        $enrollment->update([
            'status' => TrainingEnrollment::STATUS_IN_PROGRESS,
            'last_attempt_id' => $attempt->id,
        ]);

        return $attempt->fresh();
    }

    /**
     * @return Collection<int, TrainingQuestion>
     */
    public function questionsForAttempt(TrainingAttempt $attempt): Collection
    {
        $snapshot = $attempt->snapshot ?? [];
        $ids = $snapshot['question_ids'] ?? [];
        if ($ids === []) {
            return collect();
        }

        return TrainingQuestion::query()
            ->whereIn('id', $ids)
            ->with(['options'])
            ->get()
            ->sortBy(fn ($q) => array_search($q->id, $ids, true));
    }

    protected function assertCanStart(TrainingCourse $course, TrainingEnrollment $enrollment): void
    {
        if (!$course->isPublished()) {
            throw ValidationException::withMessages(['course' => [__('Training is not available.')]]);
        }

        $now = Carbon::now();
        if ($course->available_from && $now->lt($course->available_from)) {
            throw ValidationException::withMessages(['course' => [__('Training has not started yet.')]]);
        }
        if ($course->available_until && $now->gt($course->available_until)) {
            throw ValidationException::withMessages(['course' => [__('Training period has ended.')]]);
        }

        if ($enrollment->expires_at && $now->gt($enrollment->expires_at)) {
            throw ValidationException::withMessages(['enrollment' => [__('Enrollment has expired.')]]);
        }

        $attemptCount = $this->attemptRepository->countForEnrollment($enrollment->id);
        $maxAttempts = max(1, (int) $course->max_attempts);
        if ($attemptCount >= $maxAttempts) {
            throw ValidationException::withMessages(['attempts' => [__('Maximum attempts reached.')]]);
        }

        if ($course->require_content_complete_before_exam) {
            $this->assertContentComplete($course, $enrollment);
        }
    }

    protected function assertContentComplete(TrainingCourse $course, TrainingEnrollment $enrollment): void
    {
        $contents = $course->contents;
        $progress = $enrollment->content_progress ?? [];
        foreach ($contents as $content) {
            $key = (string) $content->id;
            if (empty($progress[$key])) {
                throw ValidationException::withMessages([
                    'content' => [__('Complete all training content before starting the exam.')],
                ]);
            }
        }
    }

    /**
     * @return Collection<int, TrainingQuestion>
     */
    protected function loadQuestionsForExam(TrainingCourse $course): Collection
    {
        $q = $course->questions()->with('options')->get();
        if ($course->randomize_questions) {
            return $q->shuffle()->values();
        }

        return $q->sortBy('sort_order')->values();
    }

    /**
     * @param Collection<int, TrainingQuestion> $questions
     */
    protected function buildSnapshot(TrainingCourse $course, Collection $questions): array
    {
        $questionIds = $questions->pluck('id')->all();
        $optionShuffle = [];

        foreach ($questions as $q) {
            if (!in_array($q->type, [
                TrainingQuestion::TYPE_MULTIPLE_CHOICE,
                TrainingQuestion::TYPE_MULTIPLE_SELECT,
                TrainingQuestion::TYPE_TRUE_FALSE,
            ], true)) {
                continue;
            }

            $optIds = $q->options->pluck('id')->all();
            if ($course->randomize_options && count($optIds) > 1) {
                shuffle($optIds);
            }
            $optionShuffle[(string) $q->id] = $optIds;
        }

        return [
            'question_ids' => $questionIds,
            'option_shuffle' => $optionShuffle,
        ];
    }

    /**
     * Apply snapshot shuffle to options in memory for API response.
     *
     * @return array<int, array<string, mixed>>
     */
    public function serializeQuestionsForClient(TrainingAttempt $attempt, bool $hideCorrectFlags = true): array
    {
        $snapshot = $attempt->snapshot ?? [];
        $shuffle = $snapshot['option_shuffle'] ?? [];

        $out = [];
        foreach ($this->questionsForAttempt($attempt) as $q) {
            $opts = $q->options->all();
            $order = $shuffle[(string) $q->id] ?? null;
            if (is_array($order) && $order !== []) {
                $map = collect($opts)->keyBy('id');
                $opts = [];
                foreach ($order as $oid) {
                    if ($map->has($oid)) {
                        $opts[] = $map->get($oid);
                    }
                }
            }

            $rows = [];
            foreach ($opts as $o) {
                $rows[] = [
                    'id' => $o->id,
                    'label' => $o->label,
                    'is_correct' => $hideCorrectFlags ? null : $o->is_correct,
                ];
            }

            $out[] = [
                'id' => $q->id,
                'type' => $q->type,
                'question_text' => $q->question_text,
                'points' => $q->points,
                'text_grading_mode' => $q->type === TrainingQuestion::TYPE_TEXT ? $q->text_grading_mode : null,
                'options' => $rows,
            ];
        }

        return $out;
    }

    public function enforceTimeLimit(TrainingAttempt $attempt, TrainingCourse $course): void
    {
        if (!$course->time_limit_minutes) {
            return;
        }

        $start = $attempt->started_at;
        if (!$start) {
            return;
        }

        $deadline = $start->copy()->addMinutes((int) $course->time_limit_minutes);
        if (Carbon::now()->gt($deadline)) {
            throw ValidationException::withMessages(['time' => [__('Time limit exceeded.')]]);
        }
    }
}
