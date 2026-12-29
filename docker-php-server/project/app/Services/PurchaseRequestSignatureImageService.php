<?php

namespace App\Services;

use App\Models\PurchaseRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PurchaseRequestSignatureImageService
{
    private const DISK = 'public';

    private const STORAGE_DIR = 'upload/purchase-request/pads';

    private const MAX_BYTES = 524288;

    /** @var array<string, string> */
    private const ROLE_COLUMNS = [
        'preparer' => 'preparer_signature',
        'reviewer' => 'reviewer_signature',
        'approver' => 'approver_signature',
    ];

    public function hasApproverSignature(PurchaseRequest $pr): bool
    {
        return !empty($pr->approver_signature);
    }

    /** ล้างลายเซ็นเมื่อนำใบกลับไปแก้ไข เพื่อให้พิจารณาใหม่ */
    public function clearSignatures(PurchaseRequest $pr): void
    {
        foreach (self::ROLE_COLUMNS as $role => $column) {
            $this->deleteStoredFileIfExists($pr->{$column});
            $pr->{$column} = null;
            $pr->setAttribute($role . '_signed_by', null);
            $pr->setAttribute($role . '_signed_at', null);
        }
    }

    public function syncInlineSignatures(PurchaseRequest $pr, Request $request): void
    {
        $updates = [];

        foreach (self::ROLE_COLUMNS as $role => $column) {
            $clearKey = 'signature_clear_' . $role;
            if ($request->boolean($clearKey)) {
                $this->deleteStoredFileIfExists($pr->{$column});
                $updates[$column] = null;

                continue;
            }

            $dataKey = 'signature_' . $role;
            $dataUrl = $request->input($dataKey);
            if (!is_string($dataUrl) || $dataUrl === '') {
                continue;
            }

            $binary = $this->decodeValidatedPngDataUrl($dataUrl);
            $this->deleteStoredFileIfExists($pr->{$column});
            $updates[$column] = $this->storePng($pr->id, $role, $binary);
        }

        if ($updates !== []) {
            $pr->update($updates);
        }
    }

    public function discardSignedAttachmentFile(PurchaseRequest $pr): void
    {
        $pr->refresh();
        if (!$pr->signed_attachment) {
            return;
        }
        $path = 'upload/purchase-request/' . ltrim($pr->signed_attachment, '/');
        if (Storage::disk(self::DISK)->exists($path)) {
            Storage::disk(self::DISK)->delete($path);
        }
        $pr->signed_attachment = null;
        $pr->save();
    }

    public function deleteSignatureFiles(PurchaseRequest $pr): void
    {
        foreach (self::ROLE_COLUMNS as $column) {
            $this->deleteStoredFileIfExists($pr->{$column});
        }
        if ($pr->signed_attachment) {
            $path = 'upload/purchase-request/' . ltrim($pr->signed_attachment, '/');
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

    private function storePng(int $id, string $role, string $binary): string
    {
        $name = 'pr-' . $id . '-' . $role . '-' . Str::random(8) . '.png';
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
