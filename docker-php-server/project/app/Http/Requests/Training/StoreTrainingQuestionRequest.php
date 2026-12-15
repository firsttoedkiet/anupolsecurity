<?php

namespace App\Http\Requests\Training;

use App\Models\Training\TrainingQuestion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreTrainingQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    protected function prepareForValidation(): void
    {
        $fid = $this->input('form_question_id');
        if ($fid !== null && $fid !== '') {
            $suffix = (string) $fid;
            $tfKey = 'tf_correct_'.$suffix;
            if ($this->has($tfKey)) {
                $this->merge(['tf_correct' => $this->input($tfKey)]);
            }
            $mcKey = 'mc_correct_index_'.$suffix;
            if ($this->has($mcKey)) {
                $this->merge(['mc_correct_index' => $this->input($mcKey)]);
            }
        }

        $type = $this->input('type');

        if ($type === TrainingQuestion::TYPE_TRUE_FALSE) {
            $correct = $this->input('tf_correct', 'true');
            $this->merge([
                'options' => [
                    ['label' => __('True'), 'is_correct' => $correct === 'true'],
                    ['label' => __('False'), 'is_correct' => $correct === 'false'],
                ],
                'text_grading_mode' => null,
                'correct_answer' => null,
                'case_sensitive' => false,
            ]);

            return;
        }

        if ($type === TrainingQuestion::TYPE_TEXT) {
            $this->merge([
                'options' => [],
                'case_sensitive' => $this->boolean('case_sensitive'),
            ]);

            return;
        }


        if (in_array($type, [TrainingQuestion::TYPE_MULTIPLE_CHOICE, TrainingQuestion::TYPE_MULTIPLE_SELECT], true)) {
            $raw = $this->input('options', []);
            $mcIndex = $this->input('mc_correct_index');
            $filtered = [];
            foreach ($raw as $idx => $opt) {
                $label = isset($opt['label']) ? trim((string) $opt['label']) : '';
                if ($label === '') {
                    continue;
                }
                if ($type === TrainingQuestion::TYPE_MULTIPLE_CHOICE) {
                    $isCorrect = (string) $idx === (string) $mcIndex;
                } else {
                    $isCorrect = !empty($opt['is_correct']);
                }
                $filtered[] = [
                    'label' => $label,
                    'is_correct' => $isCorrect,
                ];
            }
            $this->merge([
                'options' => $filtered,
                'text_grading_mode' => null,
                'correct_answer' => null,
                'case_sensitive' => false,
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in([
                TrainingQuestion::TYPE_MULTIPLE_CHOICE,
                TrainingQuestion::TYPE_MULTIPLE_SELECT,
                TrainingQuestion::TYPE_TRUE_FALSE,
                TrainingQuestion::TYPE_TEXT,
            ])],
            'question_text' => ['required', 'string'],
            'points' => ['required', 'integer', 'min:1', 'max:1000'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'tf_correct' => ['nullable', Rule::in(['true', 'false'])],
            'text_grading_mode' => [
                Rule::requiredIf(fn () => $this->input('type') === TrainingQuestion::TYPE_TEXT),
                'nullable',
                Rule::in([TrainingQuestion::TEXT_GRADING_AUTO, TrainingQuestion::TEXT_GRADING_MANUAL]),
            ],
            'correct_answer' => [
                Rule::requiredIf(fn () => $this->input('type') === TrainingQuestion::TYPE_TEXT
                    && $this->input('text_grading_mode') === TrainingQuestion::TEXT_GRADING_AUTO),
                'nullable',
                'string',
            ],
            'case_sensitive' => ['nullable', 'boolean'],
            'mc_correct_index' => [
                Rule::requiredIf(fn () => $this->input('type') === TrainingQuestion::TYPE_MULTIPLE_CHOICE),
                'nullable',
                'string',
            ],
            'options' => ['nullable', 'array'],
            'options.*.label' => ['nullable', 'string', 'max:2000'],
            'options.*.is_correct' => ['nullable', 'boolean'],
            'form_question_id' => ['nullable', 'string', 'max:64'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $type = $this->input('type');
            $options = $this->input('options', []);

            if (in_array($type, [TrainingQuestion::TYPE_MULTIPLE_CHOICE, TrainingQuestion::TYPE_MULTIPLE_SELECT], true)) {
                $count = count($options);
                if ($count < 2) {
                    $validator->errors()->add('options', __('Training question need two choices'));
                }
                $correctCount = 0;
                foreach ($options as $o) {
                    if (!empty($o['is_correct'])) {
                        $correctCount++;
                    }
                }
                if ($type === TrainingQuestion::TYPE_MULTIPLE_CHOICE && $count >= 2 && $correctCount !== 1) {
                    $validator->errors()->add('options', __('Training question one correct only'));
                }
                if ($type === TrainingQuestion::TYPE_MULTIPLE_SELECT && $count >= 2 && $correctCount < 1) {
                    $validator->errors()->add('options', __('Training question at least one correct'));
                }
            }
        });
    }
}
