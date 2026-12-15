<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePatrolWorkVisitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create patrol work') || $this->user()->can('manage patrol work');
    }

    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer'],
            'client_location_id' => ['required', 'integer'],
            'check_in_at' => ['required', 'date'],
            'check_out_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('notes') && is_string($this->input('notes'))) {
            $this->merge(['notes' => trim($this->input('notes'))]);
        }
    }
}
