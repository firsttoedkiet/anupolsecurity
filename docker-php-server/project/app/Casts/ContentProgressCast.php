<?php

namespace App\Casts;

use App\Models\Training\TrainingCourse;
use App\Support\Training\ContentProgressNormalizer;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;

/**
 * บังคับ content_progress เป็น map ตาม id เนื้อหา และบันทึกเป็น JSON object (ไม่ใช่ JSON array)
 */
class ContentProgressCast implements CastsAttributes
{
    /**
     * @param  \Illuminate\Database\Eloquent\Model  $model
     * @param  mixed  $value
     * @return array<string, string>
     */
    public function get($model, string $key, $value, array $attributes): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        $raw = is_string($value) ? json_decode($value, true) : $value;
        if (!is_array($raw)) {
            return [];
        }

        if ($raw === []) {
            return [];
        }

        if (!array_is_list($raw)) {
            return ContentProgressNormalizer::stringKeysOnly($raw);
        }

        $courseId = $attributes['training_course_id'] ?? $model->getAttribute('training_course_id');
        $course = $courseId ? TrainingCourse::query()->with('contents')->find($courseId) : null;

        return ContentProgressNormalizer::toKeyedByContentId($course, $raw);
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Model  $model
     * @param  mixed  $value
     * @return array<string, mixed>
     */
    public function set($model, string $key, $value, array $attributes): array
    {
        if ($value === null) {
            return [$key => null];
        }

        if (!is_array($value)) {
            return [$key => json_encode($value, JSON_UNESCAPED_UNICODE)];
        }

        $courseId = $attributes['training_course_id'] ?? $model->getAttribute('training_course_id');
        $course = $courseId ? TrainingCourse::query()->with('contents')->find($courseId) : null;
        $normalized = ContentProgressNormalizer::toKeyedByContentId($course, $value);

        if ($normalized === []) {
            return [$key => json_encode(new \stdClass(), JSON_UNESCAPED_UNICODE)];
        }

        return [$key => json_encode((object) $normalized, JSON_UNESCAPED_UNICODE)];
    }
}
