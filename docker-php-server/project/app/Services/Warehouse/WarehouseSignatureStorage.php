<?php

namespace App\Services\Warehouse;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * เก็บลายเซ็นที่วาดบนหน้าเว็บ (PNG data URL) เป็นไฟล์ และคืนพาธใน disk public
 */
class WarehouseSignatureStorage
{
    private const MAX_BYTES = 524288;

    public function store(?string $dataUrl, string $directory): string
    {
        $dataUrl = trim((string) $dataUrl);
        if ($dataUrl === '') {
            throw new InvalidArgumentException(__('กรุณาลงลายเซ็นผู้อนุมัติ'));
        }
        if (!preg_match('/^data:image\/png;base64,(.+)$/s', $dataUrl, $m)) {
            throw new InvalidArgumentException(__('รูปแบบลายเซ็นไม่ถูกต้อง'));
        }
        $binary = base64_decode($m[1], true);
        if ($binary === false || !str_starts_with($binary, "\x89PNG\r\n\x1a\n")) {
            throw new InvalidArgumentException(__('ไฟล์ลายเซ็นไม่ใช่ PNG ที่ถูกต้อง'));
        }
        if (strlen($binary) > self::MAX_BYTES) {
            throw new InvalidArgumentException(__('ขนาดลายเซ็นใหญ่เกินกำหนด'));
        }

        if (\App\Support\SignaturePng::isBlank($binary)) {
            throw new InvalidArgumentException(__('ยังไม่ได้วาดลายเซ็น กรุณาเซ็นชื่อในช่อง'));
        }

        $path = trim($directory, '/') . '/' . Str::uuid() . '.png';
        Storage::disk('public')->put($path, $binary);

        return $path;
    }
}
