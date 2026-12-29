<?php

namespace App\Services\Warehouse\Concerns;

use App\Models\User;
use App\Services\Marketing\ApproverSignatureService;
use Illuminate\Support\Facades\Storage;

/**
 * ข้อมูลหนึ่งช่องลงนาม: ใช้รูปที่เก็บกับเอกสารก่อน ถ้าไม่มีใช้ลายเซ็นในโปรไฟล์ ถ้ายังไม่มีอีกแสดงชื่อแทน
 */
trait BuildsSignerSlots
{
    public function __construct(private readonly ApproverSignatureService $signatures)
    {
    }

    /** @return array{label: string, src: ?string, text: ?string, name: ?string, at: mixed} */
    private function person(string $label, ?string $storedPath, ?User $user, mixed $at): array
    {
        $src = $storedPath && Storage::disk('public')->exists($storedPath)
            ? asset('storage/' . ltrim($storedPath, '/'))
            : ($user ? $this->signatures->previewDataUrl($user) : null);

        return ['label' => $label, 'src' => $src, 'text' => $src ? null : $user?->name, 'name' => $user?->name, 'at' => $user ? $at : null];
    }
}
