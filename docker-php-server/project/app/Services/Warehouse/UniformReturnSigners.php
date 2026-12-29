<?php

namespace App\Services\Warehouse;

use App\Models\UniformReturn;
use App\Services\Warehouse\Concerns\BuildsSignerSlots;

/** ช่องผู้อนุมัติของใบรับซื้อคืนชุด ใบเก่าเก็บชื่อที่พิมพ์ไว้แทนไฟล์ลายเซ็น */
class UniformReturnSigners
{
    use BuildsSignerSlots;

    /** @return array<string, array{label: string, src: ?string, text: ?string, name: ?string, at: mixed}> */
    public function for(UniformReturn $return): array
    {
        $slot = $this->person(__('ผู้อนุมัติ'), $return->approval_signature, $return->approver, $return->approved_at);
        if (!$return->approver) {
            $slot['text'] = $slot['name'] = $return->approval_signature;
        }

        return ['approver' => $slot];
    }
}
