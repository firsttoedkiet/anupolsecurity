<?php

namespace App\Http\Requests\Training;

use App\Models\Training\TrainingCourse;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTrainingCourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'available_from' => $this->available_from ?: null,
            'available_until' => $this->available_until ?: null,
            'category' => $this->category !== null && $this->category !== '' ? $this->category : null,
        ]);
    }

    public function rules(): array
    {
        $parentId = parentId();
        $course = $this->route('course');
        $courseId = is_object($course) ? (int) $course->getKey() : (int) $course;

        return [
            'code' => [
                'required',
                'string',
                'max:100',
                Rule::unique('training_courses', 'code')
                    ->where(fn ($q) => $q->where('parent_id', $parentId))
                    ->ignore($courseId),
            ],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'category' => ['nullable', 'string', Rule::in($this->allowedCategoryKeysForUpdate())],
            'passing_score' => ['required', 'integer', 'min:0', 'max:100'],
            'time_limit_minutes' => ['nullable', 'integer', 'min:1', 'max:1440'],
            'max_attempts' => ['required', 'integer', 'min:1', 'max:100'],
            'available_from' => ['nullable', 'date'],
            'available_until' => ['nullable', 'date', 'after_or_equal:available_from'],
            'training_expires_after_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'recurrence' => ['required', Rule::in([
                TrainingCourse::RECURRENCE_ONCE,
                TrainingCourse::RECURRENCE_MONTHLY,
                TrainingCourse::RECURRENCE_YEARLY,
            ])],
            'randomize_questions' => ['boolean'],
            'randomize_options' => ['boolean'],
            'show_result_immediately' => ['boolean'],
            'require_content_complete_before_exam' => ['boolean'],
            'status' => ['required', Rule::in([
                TrainingCourse::STATUS_DRAFT,
                TrainingCourse::STATUS_PUBLISHED,
                TrainingCourse::STATUS_INACTIVE,
            ])],
        ];
    }

    /**
     * อนุญาตค่า category เดิมที่ไม่ใช่คีย์มาตรฐานจนกว่าจะบันทึกเป็นคีย์จากรายการ
     *
     * @return array<int, string>
     */
    protected function allowedCategoryKeysForUpdate(): array
    {
        $keys = config('training.category_keys', []);
        $course = $this->route('course');
        if ($course instanceof TrainingCourse && $course->category !== null && $course->category !== ''
            && !in_array($course->category, $keys, true)) {
            $keys[] = $course->category;
        }

        return $keys;
    }
}
