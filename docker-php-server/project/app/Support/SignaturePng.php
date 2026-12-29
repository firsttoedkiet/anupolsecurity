<?php

namespace App\Support;

/**
 * ตรวจภาพลายเซ็นที่ผู้ใช้ไม่ได้วาดอะไร (แตะช่องเซ็นแล้วบันทึก)
 */
class SignaturePng
{
    /** ภาพใหญ่กว่านี้ไม่ใช่ขนาดของช่องเซ็น ไม่ถอดภาพเพื่อกันหน่วยความจำเต็ม */
    private const MAX_PIXELS = 8000000;

    /**
     * คืน true เมื่อทุกจุดในภาพเป็นสีเดียวกัน ภาพที่อ่านไม่ได้คืน false ให้การตรวจรูปแบบไฟล์เดิมตัดสิน
     */
    public static function isBlank(string $binary): bool
    {
        $size = @getimagesizefromstring($binary);
        if ($size === false || $size[0] * $size[1] < 2 || $size[0] * $size[1] > self::MAX_PIXELS) {
            return false;
        }
        $image = @imagecreatefromstring($binary);
        if ($image === false) {
            return false;
        }

        $first = imagecolorat($image, 0, 0);
        for ($y = 0; $y < $size[1]; $y++) {
            for ($x = 0; $x < $size[0]; $x++) {
                if (imagecolorat($image, $x, $y) !== $first) {
                    return false;
                }
            }
        }

        return true;
    }
}
