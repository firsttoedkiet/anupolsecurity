<?php

namespace App\Services;

use App\Models\Leave;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * ลายเซ็นในใบลา 6 ช่อง: ผู้ขอลา, สายตรวจ (บล็อกกลาง), ผู้มีอำนาจอนุมัติ 4 ระดับ
 */
class LeaveSignatureImageService
{
    private const DISK = 'public';

    private const MAX_BYTES = 524288;

    /** @var array<string, string> role key => column name */
    public const ROLE_COLUMNS = [
        'applicant' => 'sign_applicant',
        'inspector_line' => 'sign_inspector_line',
        'approver_level1' => 'sign_approver_level1',
        'approver_level2' => 'sign_approver_level2',
        'approver_level3' => 'sign_approver_level3',
        'approver_level4' => 'sign_approver_level4',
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

    public function syncInlineSignatures(Leave $leave, Request $request): void
    {
        foreach (self::ROLE_COLUMNS as $role => $column) {
            $this->syncOneRole($leave, $request, $role, $column);
        }
    }

    private function syncOneRole(Leave $leave, Request $request, string $role, string $column): void
    {
        $leave->refresh();
        $clearKey = 'signature_clear_' . $role;
        if ($request->boolean($clearKey)) {
            $this->deleteStoredFileIfExists($leave->{$column});
            $leave->update([$column => null]);

            return;
        }

        $dataKey = 'signature_' . $role;
        $dataUrl = $request->input($dataKey);
        if (!is_string($dataUrl) || $dataUrl === '') {
            return;
        }

        $binary = $this->decodeValidatedPngDataUrl($dataUrl);
        $this->deleteStoredFileIfExists($leave->{$column});
        $path = $this->storePng($leave->id, $role, $binary);
        $leave->update([$column => $path]);
    }

    public function hasAnySignature(Leave $leave): bool
    {
        foreach (self::ROLE_COLUMNS as $column) {
            if ($leave->{$column} !== null && $leave->{$column} !== '') {
                return true;
            }
        }

        return false;
    }

    public function discardSignedAttachmentFile(Leave $leave): void
    {
        $leave->refresh();
        if (!$leave->signed_attachment) {
            return;
        }
        $path = 'upload/leave/' . ltrim($leave->signed_attachment, '/');
        if (Storage::disk(self::DISK)->exists($path)) {
            Storage::disk(self::DISK)->delete($path);
        }
        $leave->signed_attachment = null;
        $leave->save();
    }

    public function deleteSignatureFiles(Leave $leave): void
    {
        $leave->refresh();
        foreach (self::ROLE_COLUMNS as $column) {
            $this->deleteStoredFileIfExists($leave->{$column});
        }
        if ($leave->signed_attachment) {
            $path = 'upload/leave/' . ltrim($leave->signed_attachment, '/');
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
        $name = 'leave-' . $id . '-' . $role . '-' . Str::random(8) . '.png';
        $path = 'upload/leave/pads/' . $name;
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
