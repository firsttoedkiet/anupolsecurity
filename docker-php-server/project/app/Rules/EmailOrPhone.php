<?php

namespace App\Rules;

use Illuminate\Contracts\Validation\Rule;

class EmailOrPhone implements Rule
{
    public function passes($attribute, $value): bool
    {
        $value = trim((string) $value);
        if ($value === '') {
            return false;
        }
        if (filter_var($value, FILTER_VALIDATE_EMAIL) !== false) {
            return true;
        }
        $digits = preg_replace('/\D/', '', $value);

        return strlen($digits) >= 8 && strlen($digits) <= 15;
    }

    public function message(): string
    {
        return __('The :attribute must be a valid email address or phone number.');
    }
}
