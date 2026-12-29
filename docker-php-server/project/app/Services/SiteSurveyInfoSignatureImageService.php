<?php

namespace App\Services;

use App\Models\SiteSurveyInfo;
use App\Models\User;
use App\Services\Marketing\ApproverSignatureService;
use App\Repositories\SiteSurveyInfoRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SiteSurveyInfoSignatureImageService
{
    private const DISK = 'public';

    private const STORAGE_DIR = 'upload/site-survey-info/pads';

    private const MAX_BYTES = 524288;

    /** @var array<string, string> */
    private const ROLE_COLUMNS = [
        'surveyor' => 'surveyor_signature_image',
    ];

    public function __construct(
        private SiteSurveyInfoRepository $siteSurveyInfoRepository,
    ) {}

    /**
     * @return array<string, string>
     */
    public static function requestValidationRules(): array
    {
        return [
            'signature_surveyor' => 'nullable|string|max:750000',
            'signature_clear_surveyor' => 'nullable|in:0,1',
        ];
    }

    public function syncInlineSignatures(SiteSurveyInfo $record, Request $request): void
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
            if (! is_string($dataUrl) || $dataUrl === '') {
                continue;
            }

            $binary = $this->decodeValidatedPngDataUrl($dataUrl);
            $this->deleteStoredFileIfExists($record->{$column});
            $updates[$column] = $this->storePng($record->id, $role, $binary);
        }

        if ($updates !== []) {
            $this->siteSurveyInfoRepository->update($record, $updates);
        }
    }

    /** ผู้สำรวจส่งผลเอง ใช้ลายเซ็นในโปรไฟล์ ถ้าไม่มีเอกสารแสดง surveyor_name แทน ผู้เรียกเป็นคนบันทึก record */
    public function stampSurveyor(SiteSurveyInfo $record, User $user): void
    {
        if (Str::squish((string) $record->surveyor_name) !== Str::squish((string) $user->name)) {
            return;
        }
        $old = $record->surveyor_signature_image;
        $record->surveyor_signature_image = app(ApproverSignatureService::class)->copyToDocument($user, self::STORAGE_DIR);
        $this->deleteStoredFileIfExists($old);
    }

    public function deleteStoredSignatures(SiteSurveyInfo $record): void
    {
        foreach (self::ROLE_COLUMNS as $column) {
            $this->deleteStoredFileIfExists($record->{$column});
        }
    }

    private function decodeValidatedPngDataUrl(string $dataUrl): string
    {
        if (! str_starts_with($dataUrl, 'data:image/png;base64,')) {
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
        $name = 'ssi-' . $id . '-' . $role . '-' . Str::random(8) . '.png';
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
