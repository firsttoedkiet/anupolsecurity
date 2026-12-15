<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ParameterZoneGuardActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merged = [];
        foreach (['date_from', 'date_to'] as $key) {
            if ($this->has($key) && $this->input($key) === '') {
                $merged[$key] = null;
            }
        }
        if ($merged !== []) {
            $this->merge($merged);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $pid = parentId();

        return [
            'guard_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(static function ($q) use ($pid): void {
                    $q->where('parent_id', $pid)->where('type', 'security guard');
                }),
            ],
            'client' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(static function ($q) use ($pid): void {
                    $q->where('parent_id', $pid)->where('type', 'client');
                }),
            ],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ];
    }
}
