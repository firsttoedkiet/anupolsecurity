<?php

namespace App\Http\Requests\Training;

use App\Models\Training\TrainingContent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreTrainingContentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    protected function prepareForValidation(): void
    {
        $kind = $this->input('content_kind', 'link');
        if ($kind === 'text') {
            $this->merge([
                'type' => TrainingContent::TYPE_TEXT,
                'external_url' => null,
            ]);

            return;
        }

        $this->merge([
            'body' => $this->filled('link_body') ? $this->input('link_body') : null,
        ]);

        $override = $this->input('type_override', 'video');
        if ($override === TrainingContent::TYPE_VIDEO) {
            $url = trim((string) $this->input('external_url', ''));
            if ($url === '') {
                $this->merge([
                    'type' => TrainingContent::TYPE_VIDEO,
                    'external_url' => null,
                ]);

                return;
            }
            $this->merge([
                'type' => TrainingContent::TYPE_VIDEO,
                'external_url' => $url,
            ]);

            return;
        }

        if ($override === TrainingContent::TYPE_PDF) {
            $this->merge([
                'type' => TrainingContent::TYPE_PDF,
                'external_url' => null,
            ]);

            return;
        }

        if ($override === TrainingContent::TYPE_IMAGE) {
            $this->merge([
                'type' => TrainingContent::TYPE_IMAGE,
                'external_url' => null,
            ]);
        }
    }

    public function rules(): array
    {
        $maxKb = (int) config('training.content_max_kb', 10240);

        return [
            'content_kind' => ['required', Rule::in(['link', 'text'])],
            'type_override' => [
                Rule::requiredIf(fn () => $this->input('content_kind') === 'link'),
                'nullable',
                Rule::in([TrainingContent::TYPE_VIDEO, TrainingContent::TYPE_PDF, TrainingContent::TYPE_IMAGE]),
            ],
            'link_body' => ['nullable', 'string'],
            'title' => ['nullable', 'string', 'max:255'],
            'body' => [
                Rule::requiredIf(fn () => $this->input('content_kind') === 'text'),
                'nullable',
                'string',
            ],
            'external_url' => [
                Rule::requiredIf(fn () => $this->input('content_kind') === 'link'
                    && $this->input('type_override') === TrainingContent::TYPE_VIDEO),
                'nullable',
                'url',
                'max:2048',
            ],
            'media_file' => [
                Rule::requiredIf(fn () => $this->input('content_kind') === 'link'
                    && in_array($this->input('type_override'), [TrainingContent::TYPE_PDF, TrainingContent::TYPE_IMAGE], true)),
                'nullable',
                'file',
                'max:'.$maxKb,
            ],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'estimated_minutes' => ['nullable', 'integer', 'min:1', 'max:1440'],
            'type' => ['required', Rule::in([
                TrainingContent::TYPE_VIDEO,
                TrainingContent::TYPE_PDF,
                TrainingContent::TYPE_IMAGE,
                TrainingContent::TYPE_TEXT,
            ])],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($this->input('content_kind') !== 'link') {
                return;
            }
            $kind = $this->input('type_override');
            $file = $this->file('media_file');
            if (!in_array($kind, [TrainingContent::TYPE_PDF, TrainingContent::TYPE_IMAGE], true) || !$file || !$file->isValid()) {
                return;
            }
            $mime = (string) $file->getMimeType();
            if ($kind === TrainingContent::TYPE_PDF && !in_array($mime, ['application/pdf', 'application/x-pdf'], true)) {
                $validator->errors()->add('media_file', __('Training content media pdf must be pdf'));
            }
            if ($kind === TrainingContent::TYPE_IMAGE && !str_starts_with($mime, 'image/')) {
                $validator->errors()->add('media_file', __('Training content media image must be image'));
            }
        });
    }
}
