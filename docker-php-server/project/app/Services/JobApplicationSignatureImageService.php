<?php

namespace App\Services;

use App\Models\JobApplication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * ลายเซ็นในใบสมัครงาน 2 ช่อง: ผู้รับสมัคร, ผู้สมัคร
 */
class JobApplicationSignatureImageService
{
    private const DISK = 'public';

    private const MAX_BYTES = 524288;

    /** @var array<string, string> role key => column name */
    public const ROLE_COLUMNS = [
        'recruiter' => 'sign_recruiter',
        'applicant' => 'sign_applicant',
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

    public function syncInlineSignatures(JobApplication $application, Request $request): void
    {
        foreach (self::ROLE_COLUMNS as $role => $column) {
            $this->syncOneRole($application, $request, $role, $column);
        }
    }

    private function syncOneRole(JobApplication $application, Request $request, string $role, string $column): void
    {
        $application->refresh();
        $clearKey = 'signature_clear_' . $role;
        if ($request->boolean($clearKey)) {
            $this->deleteStoredFileIfExists($application->{$column});
            $application->update([$column => null]);

            return;
        }

        $dataKey = 'signature_' . $role;
        $dataUrl = $request->input($dataKey);
        if (!is_string($dataUrl) || $dataUrl === '') {
            return;
        }

        $binary = $this->decodeValidatedPngDataUrl($dataUrl);
        $this->deleteStoredFileIfExists($application->{$column});
        $path = $this->storePng($application->id, $role, $binary);
        $application->update([$column => $path]);
    }

    public function syncApplicantSignatureFromMobile(JobApplication $application, Request $request): void
    {
        $sigRequest = Request::create('/', 'POST', [
            'signature_applicant' => $request->input('signature_applicant'),
        ]);
        $this->syncInlineSignatures($application, $sigRequest);
    }

    public function hasAnySignature(JobApplication $application): bool
    {
        foreach (self::ROLE_COLUMNS as $column) {
            if ($application->{$column} !== null && $application->{$column} !== '') {
                return true;
            }
        }

        return false;
    }

    public function deleteSignatureFiles(JobApplication $application): void
    {
        $application->refresh();
        foreach (self::ROLE_COLUMNS as $column) {
            $this->deleteStoredFileIfExists($application->{$column});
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
        $name = 'job-application-' . $id . '-' . $role . '-' . Str::random(8) . '.png';
        $path = 'upload/job-application/pads/' . $name;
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
