<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StorePatrolWorkAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create patrol work') || $this->user()->can('manage patrol work');
    }

    public function rules(): array
    {
        return [
            'user_ids' => ['required', 'array', 'min:1'],
            'user_ids.*' => ['integer'],
            'all_sites' => ['boolean'],
            'client_location_ids' => ['nullable', 'array'],
            'client_location_ids.*' => ['integer'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if (! $this->boolean('all_sites')) {
                $ids = array_filter(array_map('intval', (array) $this->input('client_location_ids', [])));
                if ($ids === []) {
                    $v->errors()->add('client_location_ids', __('Please select at least one site or choose all sites.'));
                }
            }
        });
    }

    protected function prepareForValidation(): void
    {
        $rawAllSites = $this->input('all_sites');
        $allSites = is_array($rawAllSites)
            ? in_array('1', $rawAllSites, true) || in_array(1, $rawAllSites, true)
            : $this->boolean('all_sites');

        $this->merge([
            'user_ids' => $this->input('user_ids', []),
            'all_sites' => $allSites,
            'client_location_ids' => array_values(array_filter(array_map('intval', (array) $this->input('client_location_ids', [])))),
        ]);
        if ($this->has('notes') && is_string($this->input('notes'))) {
            $this->merge(['notes' => trim($this->input('notes'))]);
        }
    }
}
