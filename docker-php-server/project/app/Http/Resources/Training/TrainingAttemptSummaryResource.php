<?php

namespace App\Http\Resources\Training;

use App\Models\Training\TrainingAttempt;
use Illuminate\Http\Resources\Json\JsonResource;

class TrainingAttemptSummaryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray($request): array
    {
        /** @var TrainingAttempt $a */
        $a = $this->resource;

        return [
            'id' => $a->id,
            'attempt_no' => $a->attempt_no,
            'state' => $a->state,
            'score_percent' => $a->score_percent,
            'score_awarded' => $a->score_awarded,
            'score_max' => $a->score_max,
            'passed' => $a->passed,
            'started_at' => $a->started_at?->toIso8601String(),
            'submitted_at' => $a->submitted_at?->toIso8601String(),
            'time_spent_seconds' => $a->time_spent_seconds,
        ];
    }
}
