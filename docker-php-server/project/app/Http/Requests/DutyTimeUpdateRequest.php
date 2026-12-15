<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DutyTimeUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'company' => 'required|string|max:255',
            'average_hour_per_day' => 'required|numeric|min:0|max:24',
            'notes' => 'nullable|string|max:1000',
            'duty_type' => 'required|array',
            'duty_type.*' => 'required|exists:duty_time_types,id',
            'day' => 'required|array',
            'day.*' => 'required|in:monday,tuesday,wednesday,thursday,friday,saturday,sunday',
            'from_time' => 'required|array',
            'from_time.*' => 'required|date_format:H:i',
            'to_time' => 'required|array',
            'to_time.*' => 'required|date_format:H:i|after:from_time.*',
            'id' => 'array',
            'id.*' => 'nullable|exists:duty_working_times,id',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'to_time.*.after' => 'The to time must be after the from time.',
            'duty_type.*.exists' => 'The selected duty type is invalid.',
            'day.*.in' => 'The selected day is invalid.',
        ];
    }
}
