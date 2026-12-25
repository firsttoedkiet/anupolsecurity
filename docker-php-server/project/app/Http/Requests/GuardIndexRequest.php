<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merged = [];
        if ($this->has('search')) {
            $t = trim((string) $this->input('search'));
            $merged['search'] = $t === '' ? null : $t;
        }
        foreach (['guard_type', 'client_id', 'is_active'] as $key) {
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
            'search' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', 'string', 'max:50'],
            'dir' => ['nullable', 'in:asc,desc'],
            'guard_type' => ['nullable', 'integer', Rule::exists('guard_types', 'id')->where('parent_id', $pid)],
            'client_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('parent_id', $pid)->where('type', 'client')],
            'is_active' => ['nullable', 'in:0,1'],
        ];
    }
}
