<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @return void
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function authenticate()
    {
        $this->ensureIsNotRateLimited();

        $loginField = $this->input('email');
        $field = filter_var($loginField, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone_number';
        $password = $this->input('password');
        $remember = $this->boolean('remember');

        if ($field === 'phone_number') {
            $loginField = $this->normalizePhone($loginField);
            $user = User::whereNotNull('phone_number')
                ->get()
                ->first(function ($u) use ($loginField) {
                    return $this->normalizePhone($u->phone_number) === $loginField;
                });
            if (!$user || !Hash::check($password, $user->password)) {
                RateLimiter::hit($this->throttleKey());
                throw ValidationException::withMessages([
                    'email' => trans('auth.failed'),
                ]);
            }
            Auth::login($user, $remember);
        } else {
            if (!Auth::attempt([$field => $loginField, 'password' => $password], $remember)) {
                RateLimiter::hit($this->throttleKey());
                throw ValidationException::withMessages([
                    'email' => trans('auth.failed'),
                ]);
            }
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Normalize phone number to digits only (Thai: ensure leading 0 for 9-digit mobile).
     *
     * @param string|null $value
     * @return string
     */
    private function normalizePhone($value)
    {
        $digits = preg_replace('/\D/', '', (string) $value);
        if (strlen($digits) === 9 && in_array($digits[0], ['8', '9'], true)) {
            $digits = '0' . $digits;
        }
        return $digits;
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @return void
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function ensureIsNotRateLimited()
    {
        if (!RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     *
     * @return string
     */
    public function throttleKey()
    {
        return Str::lower($this->input('email')) . '|' . $this->ip();
    }
}
