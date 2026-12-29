<?php

namespace App\Services;

use App\Models\PurchaseOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PurchaseOrderSignatureImageService
{
    private const DISK = 'public';

    private const STORAGE_DIR = 'upload/purchase-order/pads';

    private const MAX_BYTES = 524288;

    /** @var array<string, string> */
    private const ROLE_COLUMNS = [
        'order_approver' => 'order_approver_signature',
    ];

    public function hasApproverSignature(PurchaseOrder $po): bool
    {
        $col = self::ROLE_COLUMNS['order_approver'];

        return $po->{$col} !== null && $po->{$col} !== '';
    }

    public function syncInlineSignatures(PurchaseOrder $po, Request $request): void
    {
        $updates = [];

        foreach (self::ROLE_COLUMNS as $role => $column) {
            $clearKey = 'signature_clear_' . $role;
            if ($request->boolean($clearKey)) {
                $this->deleteStoredFileIfExists($po->{$column});
                $updates[$column] = null;

                continue;
            }

            $dataKey = 'signature_' . $role;
            $dataUrl = $request->input($dataKey);
            if (!is_string($dataUrl) || $dataUrl === '') {
                continue;
            }

            $binary = $this->decodeValidatedPngDataUrl($dataUrl);
            $this->deleteStoredFileIfExists($po->{$column});
            $updates[$column] = $this->storePng($po->id, $role, $binary);
        }

        if ($updates !== []) {
            $po->update($updates);
        }
    }

    public function discardSignedAttachmentFile(PurchaseOrder $po): void
    {
        $po->refresh();
        if (!$po->signed_attachment) {
            return;
        }
        $path = 'upload/purchase-order/' . ltrim($po->signed_attachment, '/');
        if (Storage::disk(self::DISK)->exists($path)) {
            Storage::disk(self::DISK)->delete($path);
        }
        $po->signed_attachment = null;
        $po->save();
    }

    public function deleteSignatureFiles(PurchaseOrder $po): void
    {
        foreach (self::ROLE_COLUMNS as $column) {
            $this->deleteStoredFileIfExists($po->{$column});
        }
        if ($po->signed_attachment) {
            $path = 'upload/purchase-order/' . ltrim($po->signed_attachment, '/');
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
        $name = 'po-' . $id . '-' . $role . '-' . Str::random(8) . '.png';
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
        return [
            'signature_order_approver' => 'nullable|string|max:750000',
            'signature_clear_order_approver' => 'nullable|in:0,1',
        ];
    }
}
