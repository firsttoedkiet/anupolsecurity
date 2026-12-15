<?php

namespace App\Http\Resources\Training;

use App\Models\Training\TrainingAttempt;
use Illuminate\Http\Resources\Json\JsonResource;

class TrainingEnrollmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray($request): array
    {
        $progress = $this->content_progress ?? [];

        return [
            'id' => $this->id,
            'training_course_id' => $this->training_course_id,
            'recurrence_period' => $this->recurrence_period,
            'status' => $this->status,
            /** จำนวนครั้งที่เริ่มสอบแล้ว (training_attempts) — เทียบกับ course.max_attempts */
            'attempts_used' => (int) ($this->attempts_count ?? 0),
            /** มีครั้งที่ยังทำไม่จบ — ให้แอปเปิดทำต่อได้แม้ attempts_used เทียบ max แล้ว */
            'in_progress_attempt_id' => TrainingAttempt::query()
                ->where('training_enrollment_id', $this->id)
                ->where('state', TrainingAttempt::STATE_IN_PROGRESS)
                ->orderByDesc('id')
                ->value('id'),
            /** Cast บนโมเดล normalize แล้ว — cast เป็น object เพื่อบังคับ JSON object ไม่ใช่ array */
            'content_progress' => (object) $progress,
            'expires_at' => $this->expires_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'course' => $this->whenLoaded('course', function () {
                return [
                    'id' => $this->course->id,
                    'code' => $this->course->code,
                    'name' => $this->course->name,
                    'category' => $this->course->category,
                    'status' => $this->course->status,
                ];
            }),
        ];
    }
}
