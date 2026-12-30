<?php

namespace App\Support;

use App\Models\User;
use App\Services\Marketing\ApproverSignatureService;
use Illuminate\Support\Facades\Storage;

/**
 * ข้อมูลหนึ่งช่องลงนาม ส่งเข้า partials/standard-signature-block เหมือนกันทุกเอกสาร
 *
 * ลำดับที่แสดง: รูปที่เก็บกับเอกสาร -> ลายเซ็นในโปรไฟล์ (เฉพาะเมื่อเจ้าของช่องกดเอง) -> ชื่อแทนลายเซ็น -> เส้นประ
 */
class DocumentSignatureSlot
{
    /**
     * @param ?User $user ผู้ที่ลงนามหรือทำรายการแล้ว ถ้ายังไม่ลงนามให้ส่ง null และใช้ $fallbackName สำหรับชื่อที่พิมพ์ไว้ล่วงหน้า
     * @param bool $signedBySelf true เมื่อผู้เรียกรู้ว่าเจ้าของช่องกดเอง ระบบไม่ลงรูปลายเซ็นให้คนที่ไม่ได้กด
     * @return array{label: string, sublabel: ?string, src: ?string, text: ?string, name: ?string, at: mixed}
     */
    public static function make(
        string $label,
        ?string $storedPublicPath,
        ?User $user,
        mixed $at,
        ?string $sublabel = null,
        ?string $fallbackName = null,
        bool $forPdf = false,
        bool $signedBySelf = false
    ): array {
        $src = self::storedImage($storedPublicPath, $forPdf)
            ?? ($signedBySelf && $user ? app(ApproverSignatureService::class)->previewDataUrl($user) : null);
        $name = $user?->name ?: ($fallbackName ?: null);

        return [
            'label' => $label,
            'sublabel' => $sublabel,
            'src' => $src,
            'text' => $src ? null : ($user?->name ?: ($at ? $name : null)),
            'name' => $name,
            'at' => $src || $name ? $at : null,
        ];
    }

    /** dompdf ปิดการโหลดจาก URL จึงต้องฝังรูปในเอกสาร */
    private static function storedImage(?string $path, bool $forPdf): ?string
    {
        $disk = Storage::disk('public');
        if (!$path || !$disk->exists($path)) {
            return null;
        }

        return $forPdf
            ? 'data:image/png;base64,' . base64_encode($disk->get($path))
            : asset('storage/' . ltrim($path, '/'));
    }
}
