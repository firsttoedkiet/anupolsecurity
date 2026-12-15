<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSchedulingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $parentId = parentId();

        return [
            'guard_ids' => ['required', 'array', 'min:1', 'max:500'],
            'guard_ids.*' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(function ($q) use ($parentId) {
                    $q->where('parent_id', $parentId)
                        ->where('type', 'security guard')
                        ->whereExists(function ($sub) {
                            $sub->from('guards')->whereColumn('guards.user_id', 'users.id');
                        });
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
            // ไม่ใช้ client_locations.parent_id อย่างเดียว — บางแถว parent_id เป็น 0 (สอดคล้อง SchedulingImportService::clientLocationsBelongingToTenant)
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
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('notes') && is_string($this->input('notes'))) {
            $this->merge(['notes' => trim($this->input('notes'))]);
        }
    }
}
