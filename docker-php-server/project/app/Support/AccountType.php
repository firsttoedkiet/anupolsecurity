<?php

namespace App\Support;

/**
 * ประเภทบัญชีบางตัวมีคำต่อท้าย เช่น HR(tip) หรือบัญชีทดสอบ Test - HR2 ให้เทียบเป็นประเภทเดียวกัน
 */
class AccountType
{
    public static function normalize(?string $type): string
    {
        $type = preg_replace('/^test - |\s*\(.*\)$/', '', strtolower(trim((string) $type)));

        return rtrim($type, '0123456789 ');
    }
}
