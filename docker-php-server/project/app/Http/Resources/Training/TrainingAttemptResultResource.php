<?php

namespace App\Http\Resources\Training;

use App\Models\Training\TrainingAttempt;
use Illuminate\Http\Resources\Json\JsonResource;

class TrainingAttemptResultResource extends JsonResource
{
    /**
     * @param \Illuminate\Http\Request $request
     * @return array<string, mixed>
     */
    public function toArray($request): array
    {
        /** @var TrainingAttempt $attempt */
        $attempt = $this->resource;

        return [
            'id' => $attempt->id,
            'attempt_no' => $attempt->attempt_no,
            'state' => $attempt->state,
            'score_percent' => $attempt->score_percent,
            'score_awarded' => $attempt->score_awarded,
            'score_max' => $attempt->score_max,
            'passed' => $attempt->passed,
            'started_at' => $attempt->started_at?->toIso8601String(),
            'submitted_at' => $attempt->submitted_at?->toIso8601String(),
            'time_spent_seconds' => $attempt->time_spent_seconds,
        ];
    }
}
