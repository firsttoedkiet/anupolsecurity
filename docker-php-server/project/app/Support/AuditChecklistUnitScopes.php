<?php

namespace App\Support;

/**
 * รหัสชุดคำถาม — เก็บ / เทียบข้อความแบบอิสระ โดย normalize เป็นรูปแบบเดียวกัน
 * เพื่อให้ "OP ", "OP" และ "op" เทียบกันได้ และข้อความภาษาไทยยังอยู่ได้
 */
class AuditChecklistUnitScopes
{
    public const MAX_LENGTH = 191;

    /**
     * trim → ช่องว่างเดียว → พิมพ์เล็ก UTF-8 (ใช้เทียบกันและเก็บในฐานข้อมูล)
     */
    public static function normalize(string $scope): string
    {
        $stripped = trim(strip_tags($scope));

        $squashed = preg_replace('/\s+/u', ' ', $stripped);
        $squashed = trim(is_string($squashed) ? $squashed : '');

        if ($squashed === '') {
            return '';
        }

        $lower = mb_strtolower($squashed, 'UTF-8');

        if (mb_strlen($lower, 'UTF-8') > self::MAX_LENGTH) {
            return mb_substr($lower, 0, self::MAX_LENGTH, 'UTF-8');
        }

        return $lower;
    }
}
