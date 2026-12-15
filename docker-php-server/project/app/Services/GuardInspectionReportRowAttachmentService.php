<?php

namespace App\Services;

use App\Models\GuardInspectionReport;
use App\Models\GuardInspectionReportRow;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class GuardInspectionReportRowAttachmentService
{
    private const DISK = 'public';

    private const STORAGE_DIR = 'upload/guard-inspection-report/row-files';

    private const MAX_KB = 5120;

    /** @var array<int, string> */
    private const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'pdf'];

    public function deleteAllStoredFilesForReport(GuardInspectionReport $report): void
    {
        foreach ($report->rows as $row) {
            $this->deleteStoredFileIfExists(is_string($row->attachment_path) ? $row->attachment_path : null);
        }
    }

    /**
     * ผูกไฟล์แนบต่อแถวหลังสร้างแถวใน DB แล้ว
     *
     * @param  array<int, int>  $formRowIndicesByDbOrder  ดัชนีแถวในฟอร์ม rows[0], … ตามลำดับแถวใน DB
     * @param  array<int, string|null>|null  $previousPathsByRowIndex  path เดิมต่อแถว (ก่อนลบแถว) เมื่อแก้ไข
     */
    public function syncRowAttachments(
        GuardInspectionReport $report,
        Request $request,
        array $formRowIndicesByDbOrder,
        ?array $previousPathsByRowIndex = null,
    ): void {
        $rows = $report->rows()->orderBy('sort_order')->get();

        foreach ($rows as $i => $rowModel) {
            $formIdx = $formRowIndicesByDbOrder[$i] ?? null;
            if ($formIdx === null) {
                continue;
            }

            $prev = null;
            if ($previousPathsByRowIndex !== null && isset($previousPathsByRowIndex[$i])) {
                $prev = $previousPathsByRowIndex[$i];
            }

            $remove = $request->boolean('rows.'.$formIdx.'.remove_attachment');
            if ($remove) {
                $this->deleteStoredFileIfExists(is_string($prev) ? $prev : null);
                $rowModel->attachment_path = null;
                $rowModel->save();

                continue;
            }

            $uploaded = $request->file('rows.'.$formIdx.'.attachment');
            if ($uploaded instanceof UploadedFile && $uploaded->isValid()) {
                $this->assertValidClientFile($uploaded);
                $this->deleteStoredFileIfExists(is_string($prev) ? $prev : null);
                $rowModel->attachment_path = $this->storeUploaded($report->id, $i, $uploaded);
                $rowModel->save();

                continue;
            }

            if (is_string($prev) && $prev !== '') {
                $rowModel->attachment_path = $prev;
                $rowModel->save();
            }
        }
    }

    private function assertValidClientFile(UploadedFile $file): void
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: '');
        if ($ext === '' || !in_array($ext, self::ALLOWED_EXTENSIONS, true)) {
            throw ValidationException::withMessages([
                'rows' => [__('รูปแบบไฟล์ไม่ถูกต้อง (รองรับ JPG, PNG, PDF)')],
            ]);
        }
        $sizeKb = $file->getSize() ? (int) ceil($file->getSize() / 1024) : 0;
        if ($sizeKb > self::MAX_KB) {
            throw ValidationException::withMessages([
                'rows' => [__('ขนาดไฟล์แนบต้องไม่เกิน :max KB', ['max' => self::MAX_KB])],
            ]);
        }
    }

    private function storeUploaded(int $reportId, int $rowIndex, UploadedFile $file): string
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: 'bin');
        $name = 'gir-attach-'.$reportId.'-'.$rowIndex.'-'.Str::random(10).'.'.$ext;
        $stored = Storage::disk(self::DISK)->putFileAs(self::STORAGE_DIR, $file, $name);
        if ($stored === false) {
            throw ValidationException::withMessages([
                'rows' => [__('ไม่สามารถบันทึกไฟล์แนบได้')],
            ]);
        }

        return $stored;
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
            $p = $row->attachment_path;
            if (is_string($p) && $p !== '') {
                $out[] = $p;
            }
        }

        return array_values(array_unique($out));
    }

    /**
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
