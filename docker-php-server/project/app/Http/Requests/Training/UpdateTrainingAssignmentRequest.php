<?php

namespace App\Http\Requests\Training;

use App\Models\Training\TrainingAssignment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTrainingAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'user_ids' => $this->input('user_ids', []),
            'role_ids' => $this->input('role_ids', []),
            'department_keys' => $this->input('department_keys', []),
        ]);
    }

    public function rules(): array
    {
        return [
            'assignment_type' => ['required', Rule::in([
                TrainingAssignment::TYPE_ALL,
                TrainingAssignment::TYPE_USERS,
                TrainingAssignment::TYPE_ROLES,
                TrainingAssignment::TYPE_DEPARTMENTS,
            ])],
            'user_ids' => ['nullable', 'array'],
            'user_ids.*' => ['integer'],
            'role_ids' => ['nullable', 'array'],
            'role_ids.*' => ['integer'],
            'department_keys' => ['nullable', 'array'],
            'department_keys.*' => ['string', 'max:191'],
        ];
    }
}
