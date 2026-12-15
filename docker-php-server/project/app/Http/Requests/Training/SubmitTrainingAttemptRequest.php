<?php

namespace App\Http\Requests\Training;

use Illuminate\Foundation\Http\FormRequest;

class SubmitTrainingAttemptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'answers' => ['required', 'array'],
            'answers.*' => ['nullable'],
            'time_spent_seconds' => ['nullable', 'integer', 'min:0', 'max:86400'],
        ];
    }
}
