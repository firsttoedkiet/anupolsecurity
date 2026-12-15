<?php

namespace App\Services;

use App\Models\ClientLocation;
use App\Models\SpotCheck;
use App\Models\User;
use App\Repositories\SpotCheckRepository;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class SpotCheckImportService
{
    public function __construct(
        protected SpotCheckRepository $repository
    ) {
    }

    /**
     * นำเข้าจาก Excel/CSV/TSV รูปแบบรายงานภายนอก (คอลัมน์ Residence, Checkpoint, วันเวลา ฯลฯ)
     *
     * @return array{error?: string, created_count?: int, skipped_count?: int, failed_count?: int, created_list?: array<int, array{detail: string}>, skipped_list?: array<int, array{detail: string, reason: string}>, failed_list?: array<int, array{detail: string, reason: string}>}
     */
    public function importFromFile(
        UploadedFile $file,
        int $parentId,
        ?int $defaultGuardId,
        bool $skipDuplicateByExternalId
    ): array {
        $path = $file->getRealPath();
        if ($path === false) {
            return ['error' => __('Invalid upload.')];
        }

        $extension = strtolower($file->getClientOriginalExtension());
        $rows = $this->loadRows($path, $extension);

        if (empty($rows)) {
            return ['error' => __('File is empty.')];
        }

        $header = array_map(function ($h) {
            $v = is_scalar($h) ? (string) $h : '';

            return trim(preg_replace('/^\xEF\xBB\xBF/', '', $v));
        }, $rows[0]);

        $colMap = $this->resolveColumns($header);
        if ($colMap['residence'] === false || $colMap['checkpoint'] === false
            || ($colMap['date'] === false && $colMap['datetime'] === false)) {
            return ['error' => __('The file must include site (Residence), checkpoint, and date/time columns.')];
        }

        $locations = ClientLocation::query()
            ->where('parent_id', $parentId)
            ->get(['id', 'site_name', 'sub_sites']);

        $createdList = [];
        $skippedList = [];
        $failedList = [];

        for ($i = 1; $i < count($rows); $i++) {
            $row = $rows[$i];
            if (! is_array($row)) {
                continue;
            }

            $rowNum = $i + 1;
            $get = function (string $key) use ($row, $colMap): string {
                $idx = $colMap[$key] ?? false;
                if ($idx === false || ! isset($row[$idx])) {
                    return '';
                }
                $v = $row[$idx];
                if ($v === null) {
                    return '';
                }
                if (is_numeric($v)) {
                    return is_float($v) ? (string) $v : (string) $v;
                }

                return trim((string) $v);
            };

            $residence = $get('residence');
            $checkpoint = $get('checkpoint');
            if ($residence === '' && $checkpoint === '') {
                continue;
            }

            $location = $this->resolveLocation($locations, $residence);
            if (! $location) {
                $failedList[] = [
                    'detail' => __('Row :row', ['row' => $rowNum]),
                    'reason' => __('Site not found: :name', ['name' => $residence ?: '-']),
                ];

                continue;
            }

            $subSites = is_array($location->sub_sites) ? $location->sub_sites : [];
            $subIndex = $this->resolveSubSiteIndex($subSites, $checkpoint);
            if ($subIndex === false) {
                $failedList[] = [
                    'detail' => __('Row :row', ['row' => $rowNum]),
                    'reason' => __('Checkpoint not found: :name', ['name' => $checkpoint ?: '-']),
                ];

                continue;
            }

            $checkedAt = $this->parseCheckedAt($get, $colMap);
            if (! $checkedAt) {
                $failedList[] = [
                    'detail' => __('Row :row', ['row' => $rowNum]),
                    'reason' => __('Invalid date or time.'),
                ];

                continue;
            }

            $guardName = $get('guard');
            $guard = $this->resolveGuard($parentId, $guardName, $defaultGuardId);
            if (! $guard) {
                $failedList[] = [
                    'detail' => __('Row :row', ['row' => $rowNum]),
                    'reason' => __('Guard not found. Enter the guard name as in the system, or choose a default guard.'),
                ];

                continue;
            }

            if ($skipDuplicateByExternalId && $this->repository->existsSameFingerprint(
                $parentId,
                (int) $guard->id,
                (int) $location->id,
                (int) $subIndex,
                $checkedAt
            )) {
                $skippedList[] = [
                    'detail' => __('Row :row', ['row' => $rowNum]),
                    'reason' => __('Skipped (already imported).'),
                ];

                continue;
            }

            $status = $this->deriveStatus($get('questionnaire'));
            $notes = $this->buildNotes($get);

            try {
                DB::transaction(function () use ($parentId, $guard, $location, $subIndex, $checkedAt, $status, $notes) {
                    $this->repository->createImported([
                        'guard_id' => $guard->id,
                        'attendance_id' => null,
                        'client_location_id' => $location->id,
                        'sub_site_index' => $subIndex,
                        'checked_at' => $checkedAt,
                        'status' => $status,
                        'notes' => $notes,
                        'photo' => null,
                        'parent_id' => $parentId,
                    ]);
                });
                $createdList[] = [
                    'detail' => $checkpoint . ' @ ' . $checkedAt->format('Y-m-d H:i:s'),
                ];
            } catch (\Throwable $e) {
                $failedList[] = [
                    'detail' => __('Row :row', ['row' => $rowNum]),
                    'reason' => $e->getMessage(),
                ];
            }
        }

        return [
            'created_count' => count($createdList),
            'skipped_count' => count($skippedList),
            'failed_count' => count($failedList),
            'created_list' => $createdList,
            'skipped_list' => $skippedList,
            'failed_list' => $failedList,
        ];
    }

    /**
     * @param  array<int, string>  $header
     * @return array<string, int|false>
     */
    private function resolveColumns(array $header): array
    {
        return [
            'external_id' => $this->findExternalIdColumn($header),
            'residence' => $this->findColumn($header, [['residence'], ['โครงการ']]),
            'guard' => $this->findColumn($header, [['security guard'], ['พนักงาน'], ['รปภ']]),
            'checkpoint' => $this->findColumn($header, [['checkpoint'], ['จุดตรวจ']]),
            'description' => $this->findColumn($header, [['รายละเอียดเพิ่มเติม'], ['description']]),
            'image' => $this->findColumn($header, [['image'], ['รูป']]),
            'questionnaire' => $this->findColumn($header, [['questionnaire'], ['แบบสอบถาม']]),
            'remark' => $this->findColumn($header, [['remark'], ['หมายเหตุ']]),
            'date' => $this->findColumn($header, [['created at date'], ['สร้างเมื่อวันที่'], ['วันที่']]),
            'time' => $this->findColumn($header, [['created at time'], ['สร้างเมื่อเวลา'], ['เวลา']]),
            'datetime' => $this->findColumn($header, [['checked_at'], ['date time'], ['วันเวลา']]),
        ];
    }

    /**
     * คอลัมน์ "ID" จากระบบเดิม — ห้ามใช้คำว่า id แบบ substring (จะไปชนกับ Description)
     */
    private function findExternalIdColumn(array $header): int|false
    {
        foreach ($header as $i => $h) {
            if (mb_strtolower(trim((string) $h)) === 'id') {
                return $i;
            }
        }

        return false;
    }

    /**
     * @param  array<int, array<int, string>>  $needles
     */
    private function findColumn(array $header, array $needles): int|false
    {
        foreach ($header as $i => $h) {
            $hNorm = mb_strtolower(trim((string) $h));
            foreach ($needles as $group) {
                $ok = true;
                foreach ($group as $word) {
                    if (! str_contains($hNorm, mb_strtolower($word))) {
                        $ok = false;
                        break;
                    }
                }
                if ($ok) {
                    return $i;
                }
            }
        }

        return false;
    }

    /**
     * @param  \Illuminate\Support\Collection<int, ClientLocation>  $locations
     */
    private function resolveLocation($locations, string $residence): ?ClientLocation
    {
        $r = trim($residence);
        if ($r === '') {
            return null;
        }
        $rNorm = $this->normalizeSiteLabel($r);
        foreach ($locations as $loc) {
            $sn = trim((string) ($loc->site_name ?? ''));
            if ($sn === '') {
                continue;
            }
            if ($sn === $r || $this->normalizeSiteLabel($sn) === $rNorm) {
                return $loc;
            }
        }

        return null;
    }

    private function normalizeSiteLabel(string $s): string
    {
        $s = preg_replace('/\s+/u', ' ', trim($s)) ?? '';

        return mb_strtolower($s);
    }

    /**
     * @param  array<int, mixed>  $subSites
     */
    private function resolveSubSiteIndex(array $subSites, string $checkpointName): int|false
    {
        $checkpointName = trim($checkpointName);
        if ($checkpointName === '') {
            return false;
        }

        foreach ($subSites as $i => $sub) {
            if (! is_array($sub)) {
                continue;
            }
            $name = isset($sub['sub_site_name']) ? trim((string) $sub['sub_site_name']) : '';
            if ($name !== '' && $name === $checkpointName) {
                return (int) $i;
            }
        }

        $cn = mb_strtolower($checkpointName);
        foreach ($subSites as $i => $sub) {
            if (! is_array($sub)) {
                continue;
            }
            $name = isset($sub['sub_site_name']) ? trim((string) $sub['sub_site_name']) : '';
            if ($name !== '' && mb_strtolower($name) === $cn) {
                return (int) $i;
            }
        }

        foreach ($subSites as $i => $sub) {
            if (! is_array($sub)) {
                continue;
            }
            $name = isset($sub['sub_site_name']) ? trim((string) $sub['sub_site_name']) : '';
            if ($name !== '' && (str_contains($checkpointName, $name) || str_contains($name, $checkpointName))) {
                return (int) $i;
            }
        }

        return false;
    }

    /**
     * @param  array<string, int|false>  $colMap
     */
    private function parseCheckedAt(callable $get, array $colMap): ?Carbon
    {
        if ($colMap['datetime'] !== false) {
            $raw = $get('datetime');
            if ($raw !== '') {
                try {
                    return Carbon::parse($raw);
                } catch (\Throwable) {
                    return null;
                }
            }
        }

        $d = $colMap['date'] !== false ? $get('date') : '';
        $t = $colMap['time'] !== false ? $get('time') : '';
        if ($d === '') {
            return null;
        }
        if ($t === '') {
            $t = '00:00:00';
        }
        if (preg_match('/^\d{1,2}:\d{2}$/', $t)) {
            $t .= ':00';
        }

        try {
            return Carbon::parse($d . ' ' . $t);
        } catch (\Throwable) {
            return null;
        }
    }

    private function resolveGuard(int $parentId, string $guardName, ?int $defaultGuardId): ?User
    {
        $name = trim($guardName);
        if ($name !== '') {
            $u = User::query()
                ->where('parent_id', $parentId)
                ->where('type', 'security guard')
                ->where('name', $name)
                ->first(['id', 'name']);
            if ($u) {
                return $u;
            }
        }

        if ($defaultGuardId !== null) {
            return User::query()
                ->where('id', $defaultGuardId)
                ->where('parent_id', $parentId)
                ->where('type', 'security guard')
                ->first(['id', 'name']);
        }

        return null;
    }

    private function deriveStatus(string $questionnaire): string
    {
        $q = mb_strtolower($questionnaire);
        if (str_contains($q, 'ผิดปกติ') || str_contains($q, 'abnormal')) {
            return SpotCheck::STATUS_ABNORMAL;
        }

        return SpotCheck::STATUS_NORMAL;
    }

    /**
     * เก็บเฉพาะหมายเหตุ (และ URL รูปถ้ามี) — ไม่เก็บ ID / คำอธิบาย / แบบสอบถามจากไฟล์ต้นทาง
     *
     * @param  callable(string): string  $get
     */
    private function buildNotes(callable $get): ?string
    {
        $parts = [];

        $remark = trim(strip_tags($get('remark')));
        if ($remark !== '') {
            $parts[] = $remark;
        }

        $img = $get('image');
        if ($img !== '' && filter_var($img, FILTER_VALIDATE_URL)) {
            $parts[] = __('Image').': '.$img;
        }

        $text = implode("\n\n", array_filter($parts, fn ($p) => $p !== ''));
        if ($text === '') {
            return null;
        }

        return mb_substr($text, 0, 65000);
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    private function loadRows(string $path, string $extension): array
    {
        if (in_array($extension, ['xlsx', 'xls'], true)) {
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
            $dataSheet = null;
            foreach ($spreadsheet->getAllSheets() as $s) {
                if ($s->getSheetState() === \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet::SHEETSTATE_HIDDEN) {
                    continue;
                }
                $firstRow = $s->rangeToArray('A1:'.$s->getHighestColumn().'1', null, true, true, false)[0] ?? [];
                $joined = implode(' ', array_map(fn ($c) => (string) ($c ?? ''), $firstRow));
                if (stripos($joined, 'checkpoint') !== false
                    || stripos($joined, 'จุดตรวจ') !== false
                    || stripos($joined, 'residence') !== false
                    || stripos($joined, 'โครงการ') !== false) {
                    $dataSheet = $s;
                    break;
                }
            }
            $sheet = $dataSheet ?? $spreadsheet->getActiveSheet();

            return $sheet->toArray();
        }

        if (in_array($extension, ['csv', 'txt'], true)) {
            return $this->loadDelimitedFile($path);
        }

        return [];
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    private function loadDelimitedFile(string $path): array
    {
        $raw = file_get_contents($path);
        if ($raw === false || $raw === '') {
            return [];
        }
        if (str_starts_with($raw, "\xEF\xBB\xBF")) {
            $raw = substr($raw, 3);
        }

        $handle = fopen('php://memory', 'r+b');
        if ($handle === false) {
            return [];
        }
        fwrite($handle, $raw);
        rewind($handle);

        $firstLine = fgets($handle);
        if ($firstLine === false) {
            fclose($handle);

            return [];
        }

        $delimiter = $this->sniffDelimiter($firstLine);
        rewind($handle);

        $rows = [];
        while (($row = fgetcsv($handle, 0, $delimiter, '"')) !== false) {
            $rows[] = $row;
        }
        fclose($handle);

        return $rows;
    }

    private function sniffDelimiter(string $firstLine): string
    {
        $tabCount = substr_count($firstLine, "\t");
        $commaCount = substr_count($firstLine, ',');

        return $tabCount >= $commaCount ? "\t" : ',';
    }
}
