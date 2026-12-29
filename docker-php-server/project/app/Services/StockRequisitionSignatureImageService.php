<?php

namespace App\Services;

use App\Models\StockRequisition;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StockRequisitionSignatureImageService
{
    private const DISK = 'public';

    private const STORAGE_DIR = 'upload/stock-requisition/pads';

    private const MAX_BYTES = 524288;

    /** @var array<string, string> */
    public const ROLE_COLUMNS = [
        'requester' => 'requester_signature',
        'recorder' => 'recorder_signature',
        'approver_disburse' => 'approver_disburse_signature',
    ];

    /** @var array<int, string> */
    private const LEGACY_COLUMNS = [
        'approver_issue_signature',
        'material_receiver_signature',
    ];

    public function hasAllSignatures(StockRequisition $requisition): bool
    {
        foreach (self::ROLE_COLUMNS as $column) {
            if ($requisition->{$column} === null || $requisition->{$column} === '') {
                return false;
            }
        }

        return true;
    }

    public function syncInlineSignatures(StockRequisition $requisition, Request $request): void
    {
        $updates = [];

        foreach (self::ROLE_COLUMNS as $role => $column) {
            $clearKey = 'signature_clear_' . $role;
            if ($request->boolean($clearKey)) {
                $this->deleteStoredFileIfExists($requisition->{$column});
                $updates[$column] = null;

                continue;
            }

            $dataKey = 'signature_' . $role;
            $dataUrl = $request->input($dataKey);
            if (!is_string($dataUrl) || $dataUrl === '') {
                continue;
            }

            $binary = $this->decodeValidatedPngDataUrl($dataUrl);
            $this->deleteStoredFileIfExists($requisition->{$column});
            $updates[$column] = $this->storePng($requisition->id, $role, $binary);
        }

        if ($updates !== []) {
            $requisition->update($updates);
        }
    }

    public function discardSignedAttachmentFile(StockRequisition $requisition): void
    {
        $requisition->refresh();
        if (!$requisition->signed_attachment) {
            return;
        }
        $path = 'upload/stock-requisition/' . ltrim($requisition->signed_attachment, '/');
        if (Storage::disk(self::DISK)->exists($path)) {
            Storage::disk(self::DISK)->delete($path);
        }
        $requisition->signed_attachment = null;
        $requisition->save();
    }

    public function deleteSignatureFiles(StockRequisition $requisition): void
    {
        foreach (self::ROLE_COLUMNS as $column) {
            $this->deleteStoredFileIfExists($requisition->{$column});
        }
        foreach (self::LEGACY_COLUMNS as $column) {
            $this->deleteStoredFileIfExists($requisition->{$column});
        }
        if ($requisition->signed_attachment) {
            $path = 'upload/stock-requisition/' . ltrim($requisition->signed_attachment, '/');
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

    private function storePng(int $requisitionId, string $role, string $binary): string
    {
        $name = 'sr-' . $requisitionId . '-' . $role . '-' . Str::random(8) . '.png';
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

    /**
     * @return array<string, string>
     */
    public static function inlineSignatureRules(): array
    {
        $rules = [];
        foreach (array_keys(self::ROLE_COLUMNS) as $role) {
            $rules['signature_' . $role] = 'nullable|string|max:750000';
            $rules['signature_clear_' . $role] = 'nullable|in:0,1';
        }

        return $rules;
    }
}
