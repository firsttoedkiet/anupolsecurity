<?php

namespace App\Services;

use App\Models\AssetInspection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AssetInspectionSignatureImageService
{
    private const DISK = 'public';

    private const STORAGE_DIR = 'upload/asset-inspection/pads';

    private const MAX_BYTES = 524288;

    /** @var array<string, string> */
    private const ROLE_COLUMNS = [
        'inspector' => 'inspector_signature',
        'purchaser' => 'purchaser_signature',
    ];

    public function syncInlineSignatures(AssetInspection $record, Request $request): void
    {
        $updates = [];

        foreach (self::ROLE_COLUMNS as $role => $column) {
            $clearKey = 'signature_clear_' . $role;
            if ($request->boolean($clearKey)) {
                $this->deleteStoredFileIfExists($record->{$column});
                $updates[$column] = null;

                continue;
            }

            $dataKey = 'signature_' . $role;
            $dataUrl = $request->input($dataKey);
            if (!is_string($dataUrl) || $dataUrl === '') {
                continue;
            }

            $binary = $this->decodeValidatedPngDataUrl($dataUrl);
            $this->deleteStoredFileIfExists($record->{$column});
            $updates[$column] = $this->storePng($record->id, $role, $binary);
        }

        if ($updates !== []) {
            $record->update($updates);
        }
    }

    /** ไม่ใช้ไฟล์แนบ — ลบไฟล์แนบเดิม (ถ้ามี) */
    public function discardSignedAttachmentFile(AssetInspection $record): void
    {
        $record->refresh();
        if (!$record->signed_attachment) {
            return;
        }
        $path = 'upload/asset-inspection/' . ltrim($record->signed_attachment, '/');
        if (Storage::disk(self::DISK)->exists($path)) {
            Storage::disk(self::DISK)->delete($path);
        }
        $record->signed_attachment = null;
        $record->save();
    }

    public function deleteAllStoredFiles(AssetInspection $record): void
    {
        foreach (self::ROLE_COLUMNS as $column) {
            $this->deleteStoredFileIfExists($record->{$column});
        }
        if ($record->signed_attachment) {
            $path = 'upload/asset-inspection/' . ltrim($record->signed_attachment, '/');
            if (Storage::disk(self::DISK)->exists($path)) {
                Storage::disk(self::DISK)->delete($path);
            }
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

    private function storePng(int $recordId, string $role, string $binary): string
    {
        $name = 'ai-' . $recordId . '-' . $role . '-' . Str::random(8) . '.png';
        $path = self::STORAGE_DIR . '/' . $name;
        Storage::disk(self::DISK)->put($path, $binary);

        return $path;
    }

    private function deleteStoredFileIfExists(?string $relativePath): void
    {
        if ($relativePath === null || $relativePath === '') {
            return;
        }
        if (Storage::disk(self::DISK)->exists($relativePath)) {
            Storage::disk(self::DISK)->delete($relativePath);
        }
    }
}
