<?php

namespace App\Http\Requests\Training;

use App\Models\Training\TrainingContent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateTrainingContentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        $maxKb = (int) config('training.content_max_kb', 10240);
        $content = TrainingContent::query()
            ->where('training_course_id', (int) $this->route('course'))
            ->where('id', (int) $this->route('content'))
            ->firstOrFail();

        $rules = [
            'title' => ['nullable', 'string', 'max:255'],
            'estimated_minutes' => ['nullable', 'integer', 'min:1', 'max:1440'],
            'media_file' => ['nullable', 'file', 'max:'.$maxKb],
        ];

        if ($content->type === TrainingContent::TYPE_TEXT) {
            $rules['body'] = ['required', 'string'];
        } else {
            $rules['body'] = ['nullable', 'string'];
        }

        if ($content->type === TrainingContent::TYPE_VIDEO) {
            $rules['external_url'] = ['required', 'url', 'max:2048'];
        }

        return $rules;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $content = TrainingContent::query()
                ->where('training_course_id', (int) $this->route('course'))
                ->where('id', (int) $this->route('content'))
                ->firstOrFail();
            $file = $this->file('media_file');
            if (!$file || !$file->isValid()) {
                return;
            }
            if (!in_array($content->type, [TrainingContent::TYPE_PDF, TrainingContent::TYPE_IMAGE], true)) {
                return;
            }
            $mime = (string) $file->getMimeType();
            if ($content->type === TrainingContent::TYPE_PDF && !in_array($mime, ['application/pdf', 'application/x-pdf'], true)) {
                $validator->errors()->add('media_file', __('Training content media pdf must be pdf'));
            }
            if ($content->type === TrainingContent::TYPE_IMAGE && !str_starts_with($mime, 'image/')) {
                $validator->errors()->add('media_file', __('Training content media image must be image'));
            }
        });
    }
}
