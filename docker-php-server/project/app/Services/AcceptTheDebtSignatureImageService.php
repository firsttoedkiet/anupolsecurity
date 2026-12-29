<?php

namespace App\Services;

use App\Models\AcceptTheDebt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AcceptTheDebtSignatureImageService
{
    private const DISK = 'public';

    private const STORAGE_DIR = 'upload/accept-the-debt/pads';

    private const MAX_BYTES = 524288;

    /** @var array<string, string> */
    private const ROLE_COLUMNS = [
        'debtor' => 'debtor_signature',
        'witness_writer' => 'witness_writer_signature',
        'witness' => 'witness_signature',
    ];

    public function syncInlineSignatures(AcceptTheDebt $record, Request $request): void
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

    /**
     * ไม่สร้างไฟล์แนบ — ลบไฟล์แนบเดิม (ถ้ามี) แล้วตั้งสถานะจากลายเซ็น
     */
    public function finalizeAfterInlineSignatures(AcceptTheDebt $record): void
    {
        $record->refresh();
        if ($record->attachment) {
            $path = 'upload/accept-the-debt/' . ltrim($record->attachment, '/');
            if (Storage::disk(self::DISK)->exists($path)) {
                Storage::disk(self::DISK)->delete($path);
            }
        }
        $hasSig = (bool) (
            $record->debtor_signature
            || $record->witness_writer_signature
            || $record->witness_signature
        );
        $record->attachment = null;
        $record->status = $hasSig ? AcceptTheDebt::STATUS_COMPLETED : AcceptTheDebt::STATUS_PENDING;
        $record->save();
    }

    public function deleteAllStoredFiles(AcceptTheDebt $record): void
    {
        foreach (self::ROLE_COLUMNS as $column) {
            $this->deleteStoredFileIfExists($record->{$column});
        }
        $this->deleteStoredFileIfExists($this->attachmentRelativePath($record->attachment));
    }

    private function attachmentRelativePath(?string $filename): ?string
    {
        if ($filename === null || $filename === '') {
            return null;
        }

        return 'upload/accept-the-debt/' . ltrim($filename, '/');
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
        $name = 'atd-' . $recordId . '-' . $role . '-' . Str::random(8) . '.png';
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
