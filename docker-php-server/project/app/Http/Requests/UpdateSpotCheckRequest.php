<?php

namespace App\Http\Requests;

use App\Models\SpotCheck;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSpotCheckRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->can('manage spot check');
    }

    public function rules(): array
    {
        return [
            'checked_at' => 'required|date',
            'status' => ['required', 'string', Rule::in([SpotCheck::STATUS_NORMAL, SpotCheck::STATUS_ABNORMAL])],
            'notes' => 'nullable|string|max:65000',
        ];
    }
}
