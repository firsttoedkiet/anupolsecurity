<?php

namespace App\Services;

use App\Models\InvoiceNew;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * ลายเซ็นในใบวางบิล / แจ้งหนี้ 4 ช่อง
 */
class InvoiceNewSignatureImageService
{
    private const DISK = 'public';

    private const MAX_BYTES = 524288;

    /** @var array<string, string> role key => column name */
    public const ROLE_COLUMNS = [
        'payment_appointment_receiver' => 'sign_payment_appointment_receiver',
        'invoice_receiver' => 'sign_invoice_receiver',
        'invoice_submitter' => 'sign_invoice_submitter',
        'authorized_signatory' => 'sign_authorized_signatory',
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

    public function syncInlineSignatures(InvoiceNew $invoice, Request $request): void
    {
        foreach (self::ROLE_COLUMNS as $role => $column) {
            $this->syncOneRole($invoice, $request, $role, $column);
        }
    }

    private function syncOneRole(InvoiceNew $invoice, Request $request, string $role, string $column): void
    {
        $invoice->refresh();
        $clearKey = 'signature_clear_' . $role;
        if ($request->boolean($clearKey)) {
            $this->deleteStoredFileIfExists($invoice->{$column});
            $invoice->update([$column => null]);

            return;
        }

        $dataKey = 'signature_' . $role;
        $dataUrl = $request->input($dataKey);
        if (!is_string($dataUrl) || $dataUrl === '') {
            return;
        }

        $binary = $this->decodeValidatedPngDataUrl($dataUrl);
        $this->deleteStoredFileIfExists($invoice->{$column});
        $path = $this->storePng($invoice->id, $role, $binary);
        $invoice->update([$column => $path]);
    }

    public function hasAnySignature(InvoiceNew $invoice): bool
    {
        foreach (self::ROLE_COLUMNS as $column) {
            if ($invoice->{$column} !== null && $invoice->{$column} !== '') {
                return true;
            }
        }

        return false;
    }

    public function deleteSignatureFiles(InvoiceNew $invoice): void
    {
        $invoice->refresh();
        foreach (self::ROLE_COLUMNS as $column) {
            $this->deleteStoredFileIfExists($invoice->{$column});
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
        $name = 'invoice-new-' . $id . '-' . $role . '-' . Str::random(8) . '.png';
        $path = 'upload/invoice-new/pads/' . $name;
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
