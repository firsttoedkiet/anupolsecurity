<?php

namespace App\Http\Requests;

use App\Models\Client;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClientIndexRequest extends FormRequest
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
        if ($this->has('parameter_zone_id') && $this->input('parameter_zone_id') === '') {
            $merged['parameter_zone_id'] = null;
        }
        if ($this->has('contract_status') && $this->input('contract_status') === '') {
            $merged['contract_status'] = null;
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
            'contract_status' => ['nullable', 'string', Rule::in(array_keys(Client::$contract_status))],
            'parameter_zone_id' => ['nullable', 'integer', Rule::exists('parameter_zones', 'id')->where('parent_id', $pid)],
            'tab' => ['nullable', 'string', Rule::in(['all', 'leads', 'current'])],
            'all_search' => ['nullable', 'string', 'max:255'],
            'all_type' => ['nullable', 'string', Rule::in(['', 'current', 'lead'])],
            'lead_status' => ['nullable', 'string', 'max:50'],
            'lead_channel' => ['nullable', 'string', 'max:50'],
            'lead_search' => ['nullable', 'string', 'max:255'],
        ];
    }
}
