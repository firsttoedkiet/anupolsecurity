<?php

namespace App\Services\Warehouse\Concerns;

use App\Models\User;
use App\Support\DocumentSignatureSlot;

/**
 * ช่องลงนามของเอกสารคลัง ผู้ใช้ที่ส่งเข้ามาคือคนที่ทำรายการเองเสมอ จึงใช้ลายเซ็นในโปรไฟล์ได้
 */
trait BuildsSignerSlots
{
    /** @return array{label: string, sublabel: ?string, src: ?string, text: ?string, name: ?string, at: mixed} */
    private function person(string $label, ?string $storedPath, ?User $user, mixed $at): array
    {
        $slot = DocumentSignatureSlot::make($label, $storedPath, $user, $at, signedBySelf: true);

        return $user ? $slot : ['at' => null] + $slot;
    }
}
