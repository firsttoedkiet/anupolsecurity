<?php

namespace App\Services;

use App\Models\PatrolOperationPlan;
use App\Repositories\PatrolOperationPlanRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PatrolOperationPlanSignatureImageService
{
    private const DISK = 'public';

    private const STORAGE_DIR = 'upload/patrol-operation-plan/pads';

    private const MAX_BYTES = 524288;

    /** @var array<string, string> */
    private const ROLE_COLUMNS = [
        'prepared' => 'prepared_signature',
        'approved' => 'approved_signature',
    ];

    public function __construct(
        private PatrolOperationPlanRepository $patrolOperationPlanRepository
    ) {}

    /**
     * @return array<string, string>
     */
    public static function requestValidationRules(): array
    {
        return [
            'signature_prepared' => 'nullable|string|max:750000',
            'signature_approved' => 'nullable|string|max:750000',
            'signature_clear_prepared' => 'nullable|in:0,1',
            'signature_clear_approved' => 'nullable|in:0,1',
        ];
    }

    public function syncInlineSignatures(PatrolOperationPlan $plan, Request $request): void
    {
        $updates = [];

        foreach (self::ROLE_COLUMNS as $role => $column) {
            $clearKey = 'signature_clear_' . $role;
            if ($request->boolean($clearKey)) {
                $this->deleteStoredFileIfExists($plan->{$column});
                $updates[$column] = null;

                continue;
            }

            $dataKey = 'signature_' . $role;
            $dataUrl = $request->input($dataKey);
            if (! is_string($dataUrl) || $dataUrl === '') {
                continue;
            }

            $binary = $this->decodeValidatedPngDataUrl($dataUrl);
            $this->deleteStoredFileIfExists($plan->{$column});
            $updates[$column] = $this->storePng($plan->id, $role, $binary);
        }

        if ($updates !== []) {
            $this->patrolOperationPlanRepository->update($plan, $updates);
        }
    }

    public function deleteStoredSignatures(PatrolOperationPlan $plan): void
    {
        foreach (self::ROLE_COLUMNS as $column) {
            $this->deleteStoredFileIfExists($plan->{$column});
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

    private function storePng(int $planId, string $role, string $binary): string
    {
        $name = 'pop-' . $planId . '-' . $role . '-' . Str::random(8) . '.png';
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
