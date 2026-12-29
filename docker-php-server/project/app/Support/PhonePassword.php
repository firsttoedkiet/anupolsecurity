<?php

namespace App\Support;

final class PhonePassword
{
    public static function matches($password, $phone): bool
    {
        if (!is_string($password) || !is_string($phone) || $password === '' || $phone === '' || !preg_match('/^[+\d\s().-]+$/u', $password)) {
            return false;
        }

        $normalize = static function (string $value): string {
            $digits = preg_replace('/\D+/', '', $value);
            if (strlen($digits) === 11 && str_starts_with($digits, '66')) {
                return '0'.substr($digits, 2);
            }

            return $digits;
        };

        $number = $normalize($phone);

        return strlen($number) >= 8 && $number === $normalize($password);
    }
}
