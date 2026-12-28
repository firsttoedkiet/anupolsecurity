<?php

namespace App\Services;

use App\Models\UnitAssetRegister;
use App\Repositories\UnitAssetRegisterRepository;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UnitAssetRegisterService
{
    public const MAX_IMAGES_PER_REGISTER = 15;

    private const IMAGE_DISK = 'public';

    private const IMAGE_DIR_PREFIX = 'upload/unit-asset-register';

    public function __construct(
        protected UnitAssetRegisterRepository $repository
    ) {
    }

    public function createForParent(int $parentId, Request $request): UnitAssetRegister
    {
        $data = $this->validateAndNormalize($request, null);
        $lines = $data['lines'];
        $header = Arr::except($data, ['lines']);

        $register = $this->repository->create(array_merge($header, ['parent_id' => $parentId, 'images' => null]));
        $newPaths = $this->persistNewImageUploads($register->id, $request);
        if ($newPaths !== []) {
            $this->repository->update($register, ['images' => $newPaths]);
        }
        $this->syncLines($register->fresh(), $lines);

        return $register->fresh(['lines']);
    }

    public function updateForParent(UnitAssetRegister $register, int $parentId, Request $request): UnitAssetRegister
    {
        if ($register->parent_id !== $parentId) {
            abort(404);
        }

        $data = $this->validateAndNormalize($request, $register);
        $lines = $data['lines'];
        $header = Arr::except($data, ['lines']);

        $this->repository->update($register, $header);
        $this->syncImageAttachments($register->fresh(), $request);
        $this->syncLines($register->fresh(), $lines);

        return $register->fresh(['lines']);
    }

    public function deleteStoredImages(UnitAssetRegister $register): void
    {
        $paths = $register->images;
        if (! is_array($paths)) {
            return;
        }
        foreach ($paths as $relative) {
            if (is_string($relative) && $relative !== '' && $this->isAllowedStoredPath($relative)
                && Storage::disk(self::IMAGE_DISK)->exists($relative)) {
                Storage::disk(self::IMAGE_DISK)->delete($relative);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateAndNormalize(Request $request, ?UnitAssetRegister $forUpdate): array
    {
        $input = $request->all();
        $lines = $this->buildLinesFromRequest($input['lines'] ?? []);
        $currentImages = [];
        if ($forUpdate !== null) {
            $raw = $forUpdate->images;
            $currentImages = is_array($raw) ? $raw : [];
        }

        $validator = Validator::make(array_merge($input, ['lines' => $lines]), [
            'company_name' => 'required|string|max:500',
            'unit_name' => 'required|string|max:500',
            'check_date' => 'required|date',
            'inspector_name' => 'nullable|string|max:255',
            'lines' => 'required|array|min:1',
            'lines.*.item_name' => 'required|string|max:2000',
            'lines.*.quantity' => 'required|integer|min:1',
            'lines.*.qty_normal' => 'required|integer|min:0',
            'lines.*.qty_damaged' => 'required|integer|min:0',
            'lines.*.qty_lost' => 'required|integer|min:0',
            'lines.*.remarks' => 'nullable|string|max:5000',
            'attachments' => 'nullable|array|max:20',
            'attachments.*' => 'file|image|mimes:jpeg,png,jpg,webp|max:' . fileMaxKb('upload'),
            'delete_images' => 'nullable|array',
            'delete_images.*' => 'string|max:512',
        ]);

        $validator->after(function ($v) use ($lines, $request, $currentImages): void {
            foreach ($lines as $i => $line) {
                $q = (int) ($line['quantity'] ?? 0);
                $n = (int) ($line['qty_normal'] ?? 0);
                $d = (int) ($line['qty_damaged'] ?? 0);
                $l = (int) ($line['qty_lost'] ?? 0);
                if ($n + $d + $l !== $q) {
                    $v->errors()->add(
                        'lines.'.$i,
                        __('unit asset register line qty sum mismatch', ['row' => $i + 1])
                    );
                }
            }

            $newFiles = $this->normalizeUploadedFiles($request->file('attachments'));

            $rawDelete = $request->input('delete_images', []);
            if (! is_array($rawDelete)) {
                $rawDelete = [];
            }
            $deletePaths = [];
            foreach ($rawDelete as $p) {
                if (is_string($p) && in_array($p, $currentImages, true) && $this->isAllowedStoredPath($p)) {
                    $deletePaths[] = $p;
                }
            }
            $deletePaths = array_values(array_unique($deletePaths));

            $remaining = count($currentImages) - count($deletePaths);
            if ($remaining < 0) {
                $remaining = 0;
            }
            if ($remaining + count($newFiles) > self::MAX_IMAGES_PER_REGISTER) {
                $v->errors()->add(
                    'attachments',
                    __('unit asset register images max', ['max' => self::MAX_IMAGES_PER_REGISTER])
                );
            }
        });

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $validated = $validator->validated();

        return [
            'company_name' => $this->sanitizeText((string) $validated['company_name']),
            'unit_name' => $this->sanitizeText((string) $validated['unit_name']),
            'check_date' => $validated['check_date'],
            'inspector_name' => isset($validated['inspector_name']) && trim((string) $validated['inspector_name']) !== ''
                ? $this->sanitizeText((string) $validated['inspector_name'])
                : null,
            'lines' => $lines,
        ];
    }

    protected function syncImageAttachments(UnitAssetRegister $register, Request $request): void
    {
        $current = $register->images;
        if (! is_array($current)) {
            $current = [];
        }

        $rawDelete = $request->input('delete_images', []);
        if (! is_array($rawDelete)) {
            $rawDelete = [];
        }
        $deleteSet = [];
        foreach ($rawDelete as $p) {
            if (is_string($p) && in_array($p, $current, true) && $this->isAllowedStoredPath($p)) {
                $deleteSet[] = $p;
            }
        }
        $deleteSet = array_unique($deleteSet);
        foreach ($deleteSet as $path) {
            if (Storage::disk(self::IMAGE_DISK)->exists($path)) {
                Storage::disk(self::IMAGE_DISK)->delete($path);
            }
        }
        $remaining = array_values(array_diff($current, $deleteSet));
        $newPaths = $this->persistNewImageUploads($register->id, $request);
        $merged = array_values(array_merge($remaining, $newPaths));
        $this->repository->update($register, ['images' => $merged === [] ? null : $merged]);
    }

    /**
     * @return list<UploadedFile>
     */
    protected function normalizeUploadedFiles(mixed $attachments): array
    {
        if ($attachments === null || $attachments === '') {
            return [];
        }
        if ($attachments instanceof UploadedFile) {
            return $attachments->isValid() ? [$attachments] : [];
        }
        if (! is_array($attachments)) {
            return [];
        }
        $out = [];
        foreach ($attachments as $file) {
            if ($file instanceof UploadedFile && $file->isValid()) {
                $out[] = $file;
            }
        }

        return $out;
    }

    /**
     * @return list<string>
     */
    protected function persistNewImageUploads(int $registerId, Request $request): array
    {
        $dir = self::IMAGE_DIR_PREFIX.'/'.$registerId;
        $saved = [];
        foreach ($this->normalizeUploadedFiles($request->file('attachments')) as $file) {
            $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
            $name = Str::uuid()->toString().'.'.$ext;
            $stored = Storage::disk(self::IMAGE_DISK)->putFileAs($dir, $file, $name);
            if (is_string($stored) && $stored !== '') {
                $saved[] = $stored;
            }
        }

        return $saved;
    }

    protected function isAllowedStoredPath(string $path): bool
    {
        return str_starts_with($path, self::IMAGE_DIR_PREFIX.'/');
    }
    /**
     * @param  array<int|string, mixed>  $rows
     * @return array<int, array<string, mixed>>
     */
    protected function buildLinesFromRequest(array $rows): array
    {
        $out = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $itemName = $this->sanitizeText((string) ($row['item_name'] ?? ''));
            if ($itemName === '') {
                continue;
            }
            $out[] = [
                'item_name' => $itemName,
                'quantity' => max(1, (int) ($row['quantity'] ?? 1)),
                'qty_normal' => max(0, (int) ($row['qty_normal'] ?? 0)),
                'qty_damaged' => max(0, (int) ($row['qty_damaged'] ?? 0)),
                'qty_lost' => max(0, (int) ($row['qty_lost'] ?? 0)),
                'remarks' => $this->nullableRemarks($row['remarks'] ?? null),
            ];
        }

        return array_values($out);
    }

    protected function nullableRemarks(mixed $raw): ?string
    {
        if ($raw === null) {
            return null;
        }
        $t = $this->sanitizeText((string) $raw);

        return $t === '' ? null : $t;
    }

    protected function sanitizeText(string $value): string
    {
        $stripped = strip_tags($value);

        return trim(preg_replace('/\s+/u', ' ', $stripped) ?? '');
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     */
    protected function syncLines(UnitAssetRegister $register, array $lines): void
    {
        $register->lines()->delete();
        foreach ($lines as $idx => $line) {
            $register->lines()->create(array_merge($line, ['line_no' => $idx]));
        }
    }
}
