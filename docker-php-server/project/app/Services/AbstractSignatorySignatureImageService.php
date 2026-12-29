<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

abstract class AbstractSignatorySignatureImageService
{
    private const DISK = 'public';

    private const MAX_BYTES = 524288;

    protected const ROLE_KEY = 'signatory';

    protected const COLUMN = 'signatory_signature';

    abstract protected function padsStorageDir(): string;

    abstract protected function filePrefix(): string;

    abstract protected function signedAttachmentStorageDir(): string;

    public function hasSignatory(Model $model): bool
    {
        $col = static::COLUMN;

        return $model->{$col} !== null && $model->{$col} !== '';
    }

    public function syncInlineSignatures(Model $model, Request $request): void
    {
        $column = static::COLUMN;
        $role = static::ROLE_KEY;
        $updates = [];

        $clearKey = 'signature_clear_' . $role;
        if ($request->boolean($clearKey)) {
            $this->deleteStoredFileIfExists($model->{$column});
            $updates[$column] = null;

            if ($updates !== []) {
                $model->update($updates);
            }

            return;
        }

        $dataKey = 'signature_' . $role;
        $dataUrl = $request->input($dataKey);
        if (!is_string($dataUrl) || $dataUrl === '') {
            return;
        }

        $binary = $this->decodeValidatedPngDataUrl($dataUrl);
        $this->deleteStoredFileIfExists($model->{$column});
        $updates[$column] = $this->storePng($model->id, $binary);

        if ($updates !== []) {
            $model->update($updates);
        }
    }

    public function discardSignedAttachmentFile(Model $model): void
    {
        $model->refresh();
        if (!$model->signed_attachment) {
            return;
        }
        $path = $this->signedAttachmentStorageDir() . '/' . ltrim($model->signed_attachment, '/');
        if (Storage::disk(self::DISK)->exists($path)) {
            Storage::disk(self::DISK)->delete($path);
        }
        $model->signed_attachment = null;
        $model->save();
    }

    public function deleteSignatureFiles(Model $model): void
    {
        $model->refresh();
        $col = static::COLUMN;
        $this->deleteStoredFileIfExists($model->{$col});
        if ($model->signed_attachment) {
            $path = $this->signedAttachmentStorageDir() . '/' . ltrim($model->signed_attachment, '/');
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

    private function storePng(int $id, string $binary): string
    {
        $name = $this->filePrefix() . '-' . $id . '-' . static::ROLE_KEY . '-' . Str::random(8) . '.png';
        $path = $this->padsStorageDir() . '/' . $name;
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
        $role = static::ROLE_KEY;

        return [
            'signature_' . $role => 'nullable|string|max:750000',
            'signature_clear_' . $role => 'nullable|in:0,1',
        ];
    }
}
