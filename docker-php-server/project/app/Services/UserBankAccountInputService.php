<?php

namespace App\Services;

class UserBankAccountInputService
{
    private const ACCOUNT_NUMBER_MAX = 32;

    private const ACCOUNT_HOLDER_MAX = 191;

    /**
     * @return array{bank_account_number: string|null, bank_account_holder: string|null}
     */
    public function normalize(?string $accountNumber, ?string $accountHolder): array
    {
        $num = $accountNumber !== null ? preg_replace('/\D/u', '', $accountNumber) : '';
        $num = mb_substr($num, 0, self::ACCOUNT_NUMBER_MAX);

        $holder = $accountHolder !== null ? trim(strip_tags($accountHolder)) : '';
        $holder = preg_replace('/\s+/u', ' ', $holder);
        $holder = mb_substr($holder, 0, self::ACCOUNT_HOLDER_MAX);

        return [
            'bank_account_number' => $num !== '' ? $num : null,
            'bank_account_holder' => $holder !== '' ? $holder : null,
        ];
    }
}
