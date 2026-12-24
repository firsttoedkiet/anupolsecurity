<?php

namespace App\Models\Concerns;

use Illuminate\Contracts\Encryption\DecryptException;

/**
 * อ่านคอลัมน์ที่ cast เป็น 'encrypted' แบบไม่พังระหว่าง migration:
 * ค่าเก่าที่เป็น plain text (ยังไม่ได้รัน app:pii-encrypt) จะคืนค่าเดิมแทนการ throw
 * ต้องใช้คู่กับ $casts => ['col' => 'encrypted'] และ $lenientEncrypted = ['col', ...]
 */
trait LenientEncryptedAttributes
{
    /** @var array<int, string> */
    protected array $lenientEncrypted = [];

    public function getAttributeValue($key)
    {
        if (! in_array($key, $this->lenientEncrypted, true)) {
            return parent::getAttributeValue($key);
        }

        try {
            return parent::getAttributeValue($key);
        } catch (DecryptException $e) {
            // ข้อมูลเดิมก่อน backfill — คืน raw plain ให้ UI ไม่พัง
            return $this->attributes[$key] ?? null;
        }
    }
}
