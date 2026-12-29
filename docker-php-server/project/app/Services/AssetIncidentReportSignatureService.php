<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AssetIncidentReportSignatureService
{
    private const DISK = 'public';

    private const STORAGE_DIR = 'upload/asset-incident-report/pads';

    private const MAX_BYTES = 524288;

    private const ROLE_KEY = 'reporter';

    public function syncReporterSignature(Request $request, int $reportId, ?string $previousPath): ?string
    {
        $clearKey = 'signature_clear_' . self::ROLE_KEY;
        $dataKey = 'signature_' . self::ROLE_KEY;

        if ($request->boolean($clearKey)) {
            $this->deleteStoredFileIfExists($previousPath);

            return null;
        }

        $dataUrl = $request->input($dataKey);
        if (is_string($dataUrl) && $dataUrl !== '') {
            $binary = $this->decodeValidatedPngDataUrl($dataUrl);
            $this->deleteStoredFileIfExists($previousPath);

            return $this->storePng($reportId, $binary);
        }

        return $previousPath;
    }

    public function deleteStoredFileIfExists(?string $relativePath): void
    {
        if ($relativePath === null || $relativePath === '') {
            return;
        }
        $path = ltrim($relativePath, '/');
        if (Storage::disk(self::DISK)->exists($path)) {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    private function decodeValidatedPngDataUrl(string $dataUrl): string
    {
        if (!str_starts_with($dataUrl, 'data:image/png;base64,')) {
            throw ValidationException::withMessages([
                'signature' => __('รูปแบบลายเซ็นไม่ถูกต้อง'),
            ]);
        }

        $encoded = substr($dataUrl, strlen('data:image/png;base64,'));
        $encoded = preg_replace('/\s+/', '', $encoded) ?? '';
        $binary = base64_decode($encoded, true);
        if ($binary === false) {
            throw ValidationException::withMessages([
                'signature' => __('ไม่สามารถถอดรหัสลายเซ็นได้'),
            ]);
        }
        if (strlen($binary) > self::MAX_BYTES) {
            throw ValidationException::withMessages([
                'signature' => __('ขนาดลายเซ็นใหญ่เกินกำหนด'),
            ]);
        }
        if (strlen($binary) < 8 || substr($binary, 0, 8) !== "\x89PNG\r\n\x1a\n") {
            throw ValidationException::withMessages([
                'signature' => __('ไฟล์ลายเซ็นไม่ใช่ PNG ที่ถูกต้อง'),
            ]);
        }
        if (\App\Support\SignaturePng::isBlank($binary)) {
            throw ValidationException::withMessages([
                'signature' => __('ยังไม่ได้วาดลายเซ็น กรุณาเซ็นชื่อในช่อง'),
            ]);
        }

        return $binary;
    }

    private function storePng(int $reportId, string $binary): string
    {
        $name = 'air-' . $reportId . '-' . Str::random(10) . '.png';
        $path = self::STORAGE_DIR . '/' . $name;
        Storage::disk(self::DISK)->put($path, $binary);

        return $path;
    }
}
