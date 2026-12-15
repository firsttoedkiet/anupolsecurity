<?php

namespace App\Http\Requests;

use App\Models\Scheduling;
use App\Support\AssignmentRangeSplit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StoreSchedulingInsertRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $parentId = parentId();

        return [
            'insert_start' => ['required', 'date'],
            'insert_end' => ['required', 'date', 'after_or_equal:insert_start'],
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
            'notes' => ['nullable', 'string', 'max:5000'],
            'insert_context_url' => ['nullable', 'string', 'max:2048'],
            'insert_post_url' => ['nullable', 'string', 'max:512'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('notes') && is_string($this->input('notes'))) {
            $this->merge(['notes' => trim($this->input('notes'))]);
        }
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $routeId = $this->route('id');
            if ($routeId === null || $routeId === '') {
                $validator->errors()->add('insert_start', __('Invalid request.'));

                return;
            }

            try {
                $rowId = (int) decrypt($routeId);
            } catch (\Throwable) {
                $validator->errors()->add('insert_start', __('Invalid request.'));

                return;
            }

            $parent = Scheduling::query()
                ->where('id', $rowId)
                ->where('parent_id', parentId())
                ->first();

            if (! $parent) {
                $validator->errors()->add('insert_start', __('Record not found.'));

                return;
            }

            try {
                AssignmentRangeSplit::split(
                    (string) $parent->start_date,
                    (string) $parent->end_date,
                    (string) $this->input('insert_start'),
                    (string) $this->input('insert_end'),
                );
            } catch (ValidationException $e) {
                foreach ($e->errors() as $key => $messages) {
                    foreach ($messages as $message) {
                        $validator->errors()->add($key, $message);
                    }
                }

                return;
            }

            if (
                (int) $this->input('client') === (int) $parent->client
                && (int) $this->input('location') === (int) $parent->location
                && (int) $this->input('duty_time') === (int) $parent->duty_time
            ) {
                $validator->errors()->add('client', __('Insert must change at least one of client, location, or duty.'));
            }
        });
    }
}
