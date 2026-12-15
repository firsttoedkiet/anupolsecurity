<?php

namespace App\Services;

use App\Models\UserDayOffEntry;
use App\Repositories\DayOffRepository;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class DayOffImportService
{
    private const ERR_CAP = 30;

    public function __construct(
        private DayOffRepository $repository,
        private DayOffService $dayOffService,
    ) {
    }

    /**
     * @return array{error?: string, created?: int, skipped?: int, failed?: int, messages?: array<int, string>}
     */
    public function importFromUploadedFile(UploadedFile $file, int $parentId): array
    {
        $path = $file->getRealPath();
        if ($path === false) {
            return ['error' => __('Invalid upload.')];
        }

        $extension = strtolower($file->getClientOriginalExtension());
        $rows = $this->loadRows($path, $extension);

        if ($rows === [] || count($rows) < 2) {
            return ['error' => __('File is empty.')];
        }

        $header = $this->normalizeHeaderRow($rows[0]);
        $cols = $this->resolveColumns($header);
        if ($cols['user_ref'] === false) {
            return ['error' => __('day off import missing user ref column')];
        }

        $created = 0;
        $skipped = 0;
        $failed = 0;
        $messages = [];

        for ($i = 1; $i < count($rows); $i++) {
            $row = $rows[$i];
            if (! is_array($row)) {
                continue;
            }
            $rowNum = $i + 1;

            $userRefRaw = trim((string) $this->getCell($row, $cols['user_ref']));
            $typeRaw = $cols['entry_type'] !== false
                ? trim((string) $this->getCell($row, $cols['entry_type']))
                : '';
            $offDate = $cols['off_date'] !== false
                ? $this->cellToDateString($this->getCell($row, $cols['off_date']))
                : null;
            $rangeStart = $cols['range_start'] !== false
                ? $this->cellToDateString($this->getCell($row, $cols['range_start']))
                : null;
            $rangeEnd = $cols['range_end'] !== false
                ? $this->cellToDateString($this->getCell($row, $cols['range_end']))
                : null;
            $note = $cols['note'] !== false
                ? trim((string) $this->getCell($row, $cols['note']))
                : '';

            if ($userRefRaw === '' && $typeRaw === '' && $offDate === null && $rangeStart === null && $rangeEnd === null && $note === '') {
                $skipped++;

                continue;
            }

            if ($userRefRaw === '') {
                $failed++;
                $this->pushMessage($messages, __('day off import row missing user ref', ['row' => $rowNum]));

                continue;
            }

            $user = $this->repository->findAssignableUserByEmailOrPhoneNormalized($parentId, $userRefRaw);
            if ($user === null) {
                $failed++;
                $this->pushMessage($messages, __('day off import row user not found', [
                    'row' => $rowNum,
                    'ref' => $userRefRaw,
                ]));

                continue;
            }

            $entryType = $this->normalizeEntryType($typeRaw);
            if ($entryType === null) {
                $failed++;
                $this->pushMessage($messages, __('day off import row bad entry type', ['row' => $rowNum]));

                continue;
            }

            $input = [
                'entry_type' => $entryType,
                'off_date' => $offDate,
                'range_start' => $rangeStart,
                'range_end' => $rangeEnd,
                'note' => $note !== '' ? $note : null,
            ];

            try {
                DB::transaction(function () use ($parentId, $user, $input): void {
                    $attributes = $this->dayOffService->validatedAttributesForStore($parentId, $user->id, $input);
                    $this->repository->create($attributes);
                });
                $created++;
            } catch (ValidationException $e) {
                $failed++;
                $msg = $e->validator->errors()->first();
                if ($msg === '') {
                    $msg = __('day off import row validation');
                }
                $this->pushMessage($messages, __('day off import row prefix', ['row' => $rowNum]).' '.$msg);
            }
        }

        return [
            'created' => $created,
            'skipped' => $skipped,
            'failed' => $failed,
            'messages' => $messages,
        ];
    }

    /**
     * @param  array<int, mixed>  $row
     */
    private function getCell(array $row, int|false $index): mixed
    {
        if ($index === false) {
            return '';
        }

        return $row[$index] ?? '';
    }

    /**
     * @return array<string, int|false>
     */
    private function resolveColumns(array $header): array
    {
        $pick = static function (array $header, array $names): int|false {
            foreach ($names as $n) {
                $i = array_search($n, $header, true);
                if ($i !== false) {
                    return (int) $i;
                }
            }

            return false;
        };

        return [
            'user_ref' => $pick($header, [
                'อีเมล / เบอร์โทร',
                'อีเมลหรือเบอร์โทร',
                'อีเมล/เบอร์',
                'email or phone',
                'Email or phone',
                'อีเมล',
                'email',
                'Email',
            ]),
            'entry_type' => $pick($header, ['ประเภท', 'entry_type', 'type', 'Entry type']),
            'off_date' => $pick($header, ['วันหยุด', 'off_date', 'Off date', 'off date']),
            'range_start' => $pick($header, ['วันเริ่ม', 'range_start', 'Range start', 'start_date', 'start']),
            'range_end' => $pick($header, ['วันสิ้นสุด', 'range_end', 'Range end', 'end_date', 'end']),
            'note' => $pick($header, ['หมายเหตุ', 'note', 'Note']),
        ];
    }

    /**
     * @param  array<int, mixed>  $row
     * @return array<int, string>
     */
    private function normalizeHeaderRow(array $row): array
    {
        return array_map(static function ($h): string {
            $v = is_scalar($h) ? (string) $h : '';

            return trim(preg_replace('/^\xEF\xBB\xBF/', '', $v));
        }, $row);
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    private function loadRows(string $path, string $extension): array
    {
        if (in_array($extension, ['xlsx', 'xls'], true)) {
            $spreadsheet = IOFactory::load($path);
            $sheet = null;
            foreach ($spreadsheet->getAllSheets() as $s) {
                if ($s->getSheetState() === Worksheet::SHEETSTATE_HIDDEN) {
                    continue;
                }
                $sheet = $s;
                break;
            }
            $sheet ??= $spreadsheet->getActiveSheet();

            /** @var array<int, array<int, mixed>> $rows */
            $rows = $sheet->toArray();

            return $rows;
        }

        $lines = file($path);
        if ($lines === false) {
            return [];
        }

        /** @var array<int, array<int, mixed>> $parsed */
        $parsed = [];
        foreach ($lines as $line) {
            $parsed[] = str_getcsv((string) $line);
        }

        return $parsed;
    }

    private function normalizeEntryType(string $raw): ?string
    {
        $t = mb_strtolower(trim($raw));
        if ($t === '' || $t === '-') {
            return null;
        }

        if (in_array($t, [UserDayOffEntry::ENTRY_SINGLE, 's', 'รายวัน', 'single day', 'วันเดียว'], true)) {
            return UserDayOffEntry::ENTRY_SINGLE;
        }
        if (in_array($t, [UserDayOffEntry::ENTRY_RANGE, 'r', 'ช่วงวัน', 'range', 'ช่วง'], true)) {
            return UserDayOffEntry::ENTRY_RANGE;
        }

        return null;
    }

    private function cellToDateString(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_numeric($value)) {
            try {
                return CarbonImmutable::instance(ExcelDate::excelToDateTimeObject((float) $value))->toDateString();
            } catch (\Throwable) {
                // fallback to string parsing
            }
        }
        $s = trim((string) $value);
        if ($s === '' || $s === '-') {
            return null;
        }

        try {
            return CarbonImmutable::parse($s)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param  array<int, string>  $messages
     */
    private function pushMessage(array &$messages, string $msg): void
    {
        if (count($messages) >= self::ERR_CAP) {
            return;
        }
        $messages[] = $msg;
    }
}
