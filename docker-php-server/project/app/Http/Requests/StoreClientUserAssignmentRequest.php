<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClientUserAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $parentId = parentId();

        return [
            'user_ids' => ['required', 'array', 'min:1', 'max:500'],
            'user_ids.*' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(function ($q) use ($parentId) {
                    $q->where('parent_id', $parentId)
                        ->whereNotIn('type', ['client', 'security guard', 'tenant', 'maintainer']);
                }),
            ],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'client' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(function ($q) use ($parentId) {
                    $q->where('parent_id', $parentId)->where('type', 'client');
                }),
            ],
            'location' => [
                'required',
                'integer',
                Rule::exists('client_locations', 'id')->where(function ($query) use ($parentId) {
                    $query->whereIn('client_id', function ($sub) use ($parentId) {
                        $sub->from('clients')
                            ->select('id')
                            ->where('parent_id', $parentId)
                            ->where('user_id', $this->input('client'));
                    });
                }),
            ],
            'duty_time' => [
                'required',
                'integer',
                Rule::exists('duty_times', 'id')->where('parent_id', $parentId),
            ],
            'notes' => ['nullable', 'string', 'max:65535'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('notes') && is_string($this->input('notes'))) {
            $this->merge(['notes' => trim($this->input('notes'))]);
        }
    }
}
