<?php

namespace App\Services;

use App\Models\GuardInspectionReport;
use App\Models\GuardInspectionReportRow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class GuardInspectionReportSignatureService
{
    private const DISK = 'public';

    private const STORAGE_DIR = 'upload/guard-inspection-report/pads';

    private const MAX_BYTES = 524288;

    /**
     * แยกชื่อรปภ. จากช่องรายชื่อ (คั่นด้วยบรรทัดใหม่ หรือ , ;)
     *
     * @return array<int, string>
     */
    public static function splitGuardNames(?string $raw): array
    {
        if ($raw === null || trim($raw) === '') {
            return [];
        }
        $parts = preg_split('/[\n\r,;]+/u', $raw) ?: [];
        $out = [];
        foreach ($parts as $p) {
            $t = trim((string) $p);
            if ($t !== '') {
                $out[] = $t;
            }
        }

        return $out;
    }

    public function deleteAllStoredFilesForReport(GuardInspectionReport $report): void
    {
        foreach ($report->rows as $row) {
            $this->deleteStoredPathsOnRow($row);
        }
    }

    public function deleteStoredPathsOnRow(GuardInspectionReportRow $row): void
    {
        $paths = $row->guard_signature_paths;
        if (!is_array($paths)) {
            return;
        }
        foreach ($paths as $p) {
            $this->deleteStoredFileIfExists(is_string($p) ? $p : null);
        }
    }

    /**
     * บันทึกลายเซ็นตามจำนวนรายชื่อในแต่ละแถว (signature_gir{formRowIndex}_{idx})
     *
     * @param  array<int, int>  $formRowIndicesByDbOrder  ดัชนีแถวในฟอร์ม (rows[0], rows[1], …) ต่อลำดับแถวใน DB หลัง normalize
     * @param  array<int, array<int, string|null>|null>|null  $previousPathsByRowIndex  ลายเซ็นเดิมต่อแถว DB ก่อนลบแถว (ใช้ตอนแก้ไข)
     */
    public function syncSignatures(GuardInspectionReport $report, Request $request, array $formRowIndicesByDbOrder, ?array $previousPathsByRowIndex = null): void
    {
        $rows = $report->rows()->orderBy('sort_order')->get();
        $inputRows = $request->input('rows', []);

        foreach ($rows as $i => $rowModel) {
            $formIdx = $formRowIndicesByDbOrder[$i] ?? null;
            if ($formIdx === null) {
                continue;
            }

            $names = self::splitGuardNames($inputRows[$formIdx]['guard_names'] ?? $rowModel->guard_names);
            $oldPaths = [];
            if (isset($previousPathsByRowIndex[$i]) && is_array($previousPathsByRowIndex[$i])) {
                $oldPaths = $previousPathsByRowIndex[$i];
            } else {
                $oldPaths = is_array($rowModel->guard_signature_paths) ? $rowModel->guard_signature_paths : [];
            }

            if ($names === []) {
                foreach ($oldPaths as $p) {
                    $this->deleteStoredFileIfExists(is_string($p) ? $p : null);
                }
                $rowModel->guard_signature_paths = null;
                $rowModel->guard_signature = null;
                $rowModel->save();

                continue;
            }

            $newPaths = [];

            foreach (array_keys($names) as $j) {
                $roleKey = 'gir' . $formIdx . '_' . $j;
                $clearKey = 'signature_clear_' . $roleKey;
                $dataKey = 'signature_' . $roleKey;

                if ($request->boolean($clearKey)) {
                    $this->deleteStoredFileIfExists($oldPaths[$j] ?? null);
                    $newPaths[$j] = null;

                    continue;
                }

                $dataUrl = $request->input($dataKey);
                if (is_string($dataUrl) && $dataUrl !== '') {
                    $binary = $this->decodeValidatedPngDataUrl($dataUrl);
                    $this->deleteStoredFileIfExists($oldPaths[$j] ?? null);
                    $newPaths[$j] = $this->storePng($report->id, $i, $j, $binary);

                    continue;
                }

                $newPaths[$j] = isset($oldPaths[$j]) && is_string($oldPaths[$j]) ? $oldPaths[$j] : null;
            }

            for ($k = count($names); $k < count($oldPaths); $k++) {
                $this->deleteStoredFileIfExists($oldPaths[$k] ?? null);
            }

            $compact = [];
            foreach (array_keys($names) as $j) {
                $compact[] = $newPaths[$j] ?? null;
            }
            $rowModel->guard_signature_paths = $compact;
            $rowModel->guard_signature = null;
            $rowModel->save();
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

    private function storePng(int $reportId, int $rowIndex, int $sigIndex, string $binary): string
    {
        $name = 'gir-' . $reportId . '-' . $rowIndex . '-' . $sigIndex . '-' . Str::random(8) . '.png';
        $path = self::STORAGE_DIR . '/' . $name;
        Storage::disk(self::DISK)->put($path, $binary);

        return $path;
    }

    public function deleteStoredFileIfExists(?string $relativePath): void
    {
        if ($relativePath === null || $relativePath === '') {
            return;
        }
        $path = ltrim($relativePath, '/');
        if (Storage::disk(self::DISK)->exists($path)) {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    /**
     * @return array<int, string>
     */
    public function flattenPathsFromReport(GuardInspectionReport $report): array
    {
        $out = [];
        foreach ($report->rows as $row) {
            $paths = $row->guard_signature_paths;
            if (!is_array($paths)) {
                continue;
            }
            foreach ($paths as $p) {
                if (is_string($p) && $p !== '') {
                    $out[] = $p;
                }
            }
        }

        return array_values(array_unique($out));
    }

    /**
     * ลบไฟล์ที่ไม่อ้างอิงหลังอัปเดต (เช่น แถวถูกลบ)
     *
     * @param  array<int, string>  $pathsBefore
     * @param  array<int, string>  $pathsAfter
     */
    public function deletePathsRemovedAfterUpdate(array $pathsBefore, array $pathsAfter): void
    {
        $after = array_flip($pathsAfter);
        foreach ($pathsBefore as $p) {
            if ($p !== '' && !isset($after[$p])) {
                $this->deleteStoredFileIfExists($p);
            }
        }
    }
}
