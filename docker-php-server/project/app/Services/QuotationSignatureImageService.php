<?php

namespace App\Services;

use App\Models\Quotation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * ลายเซ็นในใบเสนอราคา 3 ช่อง: ผู้เสนอราคา, กรรมการผู้จัดการ, ผู้ยืนยันการสั่งจ้าง
 */
class QuotationSignatureImageService
{
    private const DISK = 'public';

    private const MAX_BYTES = 524288;

    /** @var array<string, string> role key => column name */
    public const ROLE_COLUMNS = [
        'proposer' => 'sign_proposer',
        'managing_director' => 'sign_managing_director',
        'order_confirmer' => 'signatory_signature',
    ];

    public static function inlineSignatureRules(): array
    {
        $rules = [];
        foreach (array_keys(self::ROLE_COLUMNS) as $role) {
            $rules['signature_' . $role] = 'nullable|string|max:750000';
            $rules['signature_clear_' . $role] = 'nullable|in:0,1';
        }

        return $rules;
    }

    public function syncInlineSignatures(Quotation $quotation, Request $request): void
    {
        foreach (self::ROLE_COLUMNS as $role => $column) {
            $this->syncOneRole($quotation, $request, $role, $column);
        }
    }

    private function syncOneRole(Quotation $quotation, Request $request, string $role, string $column): void
    {
        $quotation->refresh();
        $clearKey = 'signature_clear_' . $role;
        if ($request->boolean($clearKey)) {
            $this->deleteStoredFileIfExists($quotation->{$column});
            $quotation->update([$column => null]);

            return;
        }

        $dataKey = 'signature_' . $role;
        $dataUrl = $request->input($dataKey);
        if (!is_string($dataUrl) || $dataUrl === '') {
            return;
        }

        $binary = $this->decodeValidatedPngDataUrl($dataUrl);
        $this->deleteStoredFileIfExists($quotation->{$column});
        $path = $this->storePng($quotation->id, $role, $binary);
        $quotation->update([$column => $path]);
    }

    public function hasAnySignature(Quotation $quotation): bool
    {
        foreach (self::ROLE_COLUMNS as $column) {
            if ($quotation->{$column} !== null && $quotation->{$column} !== '') {
                return true;
            }
        }

        return false;
    }

    public function discardSignedAttachmentFile(Quotation $quotation): void
    {
        $quotation->refresh();
        if (!$quotation->signed_document) {
            return;
        }
        $path = 'upload/quotation/signed/' . ltrim($quotation->signed_document, '/');
        if (Storage::disk(self::DISK)->exists($path)) {
            Storage::disk(self::DISK)->delete($path);
        }
        $quotation->signed_document = null;
        $quotation->save();
    }

    public function deleteSignatureFiles(Quotation $quotation): void
    {
        $quotation->refresh();
        foreach (self::ROLE_COLUMNS as $column) {
            $this->deleteStoredFileIfExists($quotation->{$column});
        }
        if ($quotation->signed_document) {
            $path = 'upload/quotation/signed/' . ltrim($quotation->signed_document, '/');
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
        $name = 'quotation-' . $id . '-' . $role . '-' . Str::random(8) . '.png';
        $path = 'upload/quotation/pads/' . $name;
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
