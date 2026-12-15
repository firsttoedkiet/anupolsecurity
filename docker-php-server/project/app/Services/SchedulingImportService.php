<?php

namespace App\Services;

use App\Models\Client;
use App\Models\ClientLocation;
use App\Models\DutyTime;
use App\Models\Scheduling;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SchedulingImportService
{
    public function __construct(
        private ReplacementGuardAvailabilityService $replacementGuardAvailabilityService,
        private SchedulingRangeExcludingDayOffService $schedulingRangeExcludingDayOffService
    ) {
    }

    /**
     * @return array{imported: int, skipped: int, errors: array<int, string>}
     */
    public function importFromRows(array $rows, int $parentId): array
    {
        if (count($rows) < 2) {
            return ['imported' => 0, 'skipped' => 0, 'errors' => [__('File is empty.')]];
        }

        $header = array_map(function ($h) {
            $v = is_scalar($h) ? (string) $h : '';

            return trim(preg_replace('/^\xEF\xBB\xBF/', '', $v));
        }, $rows[0]);

        $cols = $this->mapColumns($header);
        if (! $this->columnsSufficient($cols)) {
            return [
                'imported' => 0,
                'skipped' => 0,
                'errors' => ['คอลัมน์ไม่ครบหรือหัวตารางไม่ตรงเทมเพลต — กรุณาดาวน์โหลดเทมเพลตล่าสุดจากปุ่ม "ดาวน์โหลดเทมเพลต Excel"'],
            ];
        }

        $imported = 0;
        $skipped = 0;
        $errors = [];

        for ($i = 1; $i < count($rows); $i++) {
            $row = $rows[$i];
            $rowNum = $i + 1;

            $guardRef = $this->extractGuardRef($row, $cols);
            $clientRef = $this->extractClientRef($row, $cols);
            $siteRef = $cols['site_ref'] !== false ? trim((string) $this->getCell($row, $cols['site_ref'])) : '';
            $dutyTitle = trim((string) $this->getCell($row, $cols['duty_title']));
            $startRaw = $this->getCell($row, $cols['start_date']);
            $endRaw = $this->getCell($row, $cols['end_date']);
            $notes = $cols['notes'] !== false ? trim((string) $this->getCell($row, $cols['notes'])) : '';

            if ($guardRef === '' && $clientRef === '' && $siteRef === '' && $dutyTitle === '' && $startRaw === '' && $endRaw === '') {
                $skipped++;
                continue;
            }

            if ($guardRef === '' || $clientRef === '' || $siteRef === '' || $dutyTitle === '' || $startRaw === '' || $endRaw === '') {
                $skipped++;
                if (count($errors) < 25) {
                    $errors[] = 'แถว ' . $rowNum . ': กรอกข้อมูลไม่ครบ (รปภ., ลูกค้า, ไซต์, ชื่อกะ, วันที่เริ่ม–สิ้นสุด)';
                }
                continue;
            }

            $guard = $this->resolveUserByRef($guardRef, 'security guard', $parentId);
            if ($guard === null) {
                $skipped++;
                if (count($errors) < 25) {
                    $errors[] = 'แถว ' . $rowNum . ': ไม่พบรปภ. จากอีเมล/เบอร์ที่ระบุ';
                }
                continue;
            }

            $clientUser = $this->resolveUserByRef($clientRef, 'client', $parentId);
            if ($clientUser === null) {
                $skipped++;
                if (count($errors) < 25) {
                    $errors[] = 'แถว ' . $rowNum . ': ไม่พบลูกค้าจากอีเมล/เบอร์ที่ระบุ';
                }
                continue;
            }

            $clientRecord = Client::query()
                ->where('user_id', $clientUser->id)
                ->where('parent_id', $parentId)
                ->first();
            if ($clientRecord === null) {
                $skipped++;
                if (count($errors) < 25) {
                    $errors[] = 'แถว ' . $rowNum . ': ไม่พบข้อมูลลูกค้าในระบบ';
                }
                continue;
            }

            $locationId = $this->resolveLocationFromRef($clientRecord->id, $parentId, $siteRef);
            if ($locationId === null) {
                $skipped++;
                if (count($errors) < 25) {
                    $errors[] = $this->formatLocationNotFoundMessage($rowNum, $siteRef, $clientRecord->id, $parentId);
                }
                continue;
            }

            $duty = DutyTime::query()
                ->where('parent_id', $parentId)
                ->get()
                ->first(fn (DutyTime $d) => strcasecmp(trim($d->title), $dutyTitle) === 0);
            if ($duty === null) {
                $skipped++;
                if (count($errors) < 25) {
                    $errors[] = 'แถว ' . $rowNum . ': ไม่พบชื่อกะ "' . $dutyTitle . '" ในเวลาปฏิบัติงาน';
                }
                continue;
            }

            $startDate = $this->parseDate($startRaw);
            $endDate = $this->parseDate($endRaw);
            if ($startDate === null || $endDate === null) {
                $skipped++;
                if (count($errors) < 25) {
                    $errors[] = 'แถว ' . $rowNum . ': รูปแบบวันที่ไม่ถูกต้อง (ใช้ วัน/เดือน/ปี หรือ ปี-เดือน-วัน)';
                }
                continue;
            }
            if ($endDate < $startDate) {
                $skipped++;
                if (count($errors) < 25) {
                    $errors[] = 'แถว ' . $rowNum . ': วันสิ้นสุดต้องไม่ก่อนวันเริ่ม';
                }
                continue;
            }

            $guardId = (int) $guard->id;
            $segments = $this->schedulingRangeExcludingDayOffService->workSegmentsExcludingDayOffs(
                $parentId,
                $guardId,
                $startDate,
                $endDate
            );
            if ($segments === []) {
                $skipped++;
                if (count($errors) < 25) {
                    $gName = trim((string) ($guard->name ?? ''));
                    $who = $gName !== '' ? 'รปภ. '.$gName.' ' : 'รปภ. คนนี้ ';
                    $errors[] = __('scheduling import row conflict', [
                        'row' => $rowNum,
                        'who' => $who,
                        'reason' => __('scheduling import row skipped day off only'),
                    ]);
                }
                continue;
            }

            $rowCreated = false;
            foreach ($segments as $segment) {
                if ($this->replacementGuardAvailabilityService->guardHasShiftConflictForNewSchedule(
                    $parentId,
                    $guardId,
                    $segment['start'],
                    $segment['end'],
                    (int) $duty->id
                )) {
                    continue;
                }

                try {
                    DB::transaction(function () use ($guard, $clientUser, $locationId, $duty, $segment, $notes, $parentId) {
                        $scheduling = new Scheduling();
                        $scheduling->guard_id = $guard->id;
                        $scheduling->client = $clientUser->id;
                        $scheduling->location = $locationId;
                        $scheduling->duty_time = $duty->id;
                        $scheduling->start_date = $segment['start'];
                        $scheduling->end_date = $segment['end'];
                        $scheduling->notes = $notes !== '' ? $notes : null;
                        $scheduling->parent_id = $parentId;
                        $scheduling->save();
                    });
                    $imported++;
                    $rowCreated = true;
                } catch (\Throwable $e) {
                    if (count($errors) < 25) {
                        $errors[] = 'แถว '.$rowNum.': บันทึกไม่สำเร็จ';
                    }
                }
            }

            if (! $rowCreated) {
                $skipped++;
                if (count($errors) < 25) {
                    $gName = trim((string) ($guard->name ?? ''));
                    $who = $gName !== '' ? 'รปภ. '.$gName.' ' : 'รปภ. คนนี้ ';
                    $errors[] = __('scheduling import row conflict', [
                        'row' => $rowNum,
                        'who' => $who,
                        'reason' => __('scheduling import row skipped shift'),
                    ]);
                }
                continue;
            }
        }

        return ['imported' => $imported, 'skipped' => $skipped, 'errors' => $errors];
    }

    /**
     * @param  array<string, int|false>  $cols
     */
    private function columnsSufficient(array $cols): bool
    {
        $hasGuard = ($cols['guard_ref'] !== false) || ($cols['guard_email'] !== false) || ($cols['guard_phone'] !== false);
        $hasClient = ($cols['client_ref'] !== false) || ($cols['client_email'] !== false) || ($cols['client_phone'] !== false);
        $hasSite = $cols['site_ref'] !== false;

        return $hasGuard && $hasClient && $hasSite
            && $cols['duty_title'] !== false
            && $cols['start_date'] !== false
            && $cols['end_date'] !== false;
    }

    /**
     * @return array<string, int|false>
     */
    private function mapColumns(array $header): array
    {
        $col = fn ($th, $en) => (array_search($th, $header) !== false) ? array_search($th, $header) : array_search($en, $header);
        $colFirst = fn (...$names) => array_reduce($names, fn ($r, $n) => $r !== false ? $r : $col($n, $n), false);

        $guardRef = $colFirst(
            'รปภ. (อีเมลหรือเบอร์โทร)',
            'รปภ. (อีเมลหรือเบอร์)',
            'รปภ.',
            'guard',
            'guard_ref'
        );
        $clientRef = $colFirst(
            'ลูกค้า (อีเมลหรือเบอร์โทร)',
            'ลูกค้า (อีเมลหรือเบอร์)',
            'ลูกค้า',
            'client',
            'client_ref'
        );
        $siteRef = $colFirst('ไซต์ (ชื่อหรือรหัส)', 'ไซต์', 'site', 'ชื่อไซต์', 'site_name');

        return [
            'guard_ref' => $guardRef !== false ? $guardRef : false,
            'guard_email' => $col('อีเมลรปภ.', 'guard_email'),
            'guard_phone' => $col('โทรศัพท์รปภ.', 'guard_phone'),
            'client_ref' => $clientRef !== false ? $clientRef : false,
            'client_email' => $col('อีเมลลูกค้า', 'client_email'),
            'client_phone' => $col('โทรศัพท์ลูกค้า', 'client_phone'),
            'site_ref' => $siteRef !== false ? $siteRef : false,
            'duty_title' => $col('ชื่อกะ', 'duty_title'),
            'start_date' => $colFirst('วันที่เริ่ม', 'start_date'),
            'end_date' => $colFirst('วันที่สิ้นสุด', 'end_date'),
            'notes' => $col('หมายเหตุ', 'notes'),
        ];
    }

    /**
     * @param  array<string, int|false>  $cols
     */
    private function extractGuardRef(array $row, array $cols): string
    {
        if ($cols['guard_ref'] !== false) {
            $v = trim((string) $this->getCell($row, $cols['guard_ref']));
            if ($v !== '') {
                return $v;
            }
        }
        $gE = $cols['guard_email'] !== false ? trim((string) $this->getCell($row, $cols['guard_email'])) : '';
        $gP = $cols['guard_phone'] !== false ? trim((string) $this->getCell($row, $cols['guard_phone'])) : '';

        return $gE !== '' ? $gE : $gP;
    }

    /**
     * @param  array<string, int|false>  $cols
     */
    private function extractClientRef(array $row, array $cols): string
    {
        if ($cols['client_ref'] !== false) {
            $v = trim((string) $this->getCell($row, $cols['client_ref']));
            if ($v !== '') {
                return $v;
            }
        }
        $cE = $cols['client_email'] !== false ? trim((string) $this->getCell($row, $cols['client_email'])) : '';
        $cP = $cols['client_phone'] !== false ? trim((string) $this->getCell($row, $cols['client_phone'])) : '';

        return $cE !== '' ? $cE : $cP;
    }

    private function resolveUserByRef(string $ref, string $type, int $parentId): ?User
    {
        $ref = trim($ref);
        if ($ref === '') {
            return null;
        }

        $q = User::query()->where('parent_id', $parentId)->where('type', $type);

        if (str_contains($ref, '@')) {
            return $q->whereRaw('LOWER(email) = ?', [strtolower($ref)])->first();
        }

        $users = $q->get();
        foreach ($users as $u) {
            if ($this->phonesMatch($ref, $u->phone_number ?? '')) {
                return $u;
            }
        }

        return null;
    }

    private function phonesMatch(string $input, string $stored): bool
    {
        $a = preg_replace('/\D+/', '', $input);
        $b = preg_replace('/\D+/', '', $stored);
        if ($a === '' || $b === '') {
            return false;
        }
        if ($a === $b) {
            return true;
        }
        $ta = strlen($a) >= 9 ? substr($a, -9) : $a;
        $tb = strlen($b) >= 9 ? substr($b, -9) : $b;

        return $ta === $tb;
    }

    private function resolveLocationFromRef(int $clientTableId, int $parentId, string $siteRef): ?int
    {
        $siteRef = $this->cleanSiteInput($siteRef);
        if ($siteRef === '') {
            return null;
        }

        if (preg_match('/^\d+$/', $siteRef)) {
            $id = (int) $siteRef;
            $loc = $this->clientLocationsBelongingToTenant($parentId)
                ->where('client_locations.id', $id)
                ->where('client_locations.client_id', $clientTableId)
                ->first();

            return $loc ? (int) $loc->id : null;
        }

        return $this->resolveClientLocationByName($clientTableId, $parentId, $siteRef);
    }

    /**
     * ใช้ clients.parent_id เป็นหลัก — บางแถว client_locations.parent_id เป็น 0 ทำให้ค้นด้วย parent_id บนไซต์ไม่เจอ
     */
    private function clientLocationsBelongingToTenant(int $parentId): \Illuminate\Database\Eloquent\Builder
    {
        return ClientLocation::query()
            ->join('clients', 'clients.id', '=', 'client_locations.client_id')
            ->where('clients.parent_id', $parentId)
            ->select('client_locations.*');
    }

    /**
     * ตัดช่องว่างพิเศษ / ตัวอักษรที่มองไม่เห็นจาก Excel
     */
    private function formatLocationNotFoundMessage(int $rowNum, string $siteRef, int $clientTableId, int $parentId): string
    {
        $clean = $this->cleanSiteInput($siteRef);
        if ($clean === '') {
            return 'แถว ' . $rowNum . ': ไม่พบไซต์ (ชื่อหรือรหัสไม่ตรงกับลูกค้านี้)';
        }
        if (preg_match('/^\d+$/', $clean)) {
            $id = (int) $clean;
            $any = $this->clientLocationsBelongingToTenant($parentId)
                ->where('client_locations.id', $id)
                ->first();
            if ($any === null) {
                return 'แถว ' . $rowNum . ': ไม่มีรหัสไซต์ ' . $id . ' ในระบบขององค์กรนี้ (หรือไซต์ไม่ได้ผูกกับลูกค้าใน tenant นี้)';
            }
            if ((int) $any->client_id !== $clientTableId) {
                return 'แถว ' . $rowNum . ': รหัสไซต์ ' . $id . ' เป็นของลูกค้าคนอื่น — ตรวจสอบว่าเบอร์/อีเมลลูกค้าในแถวตรงกับลูกค้าที่มีไซต์นี้ (หรือหัวคอลัมน์ต้องตรงเทมเพลต ไม่ให้คอลัมน์เลื่อน)';
            }
        }

        return 'แถว ' . $rowNum . ': ไม่พบไซต์ "' . $clean . '" สำหรับลูกค้านี้';
    }

    private function cleanSiteInput(string $s): string
    {
        $s = trim($s);
        $s = preg_replace('/[\x{00A0}\x{200B}-\x{200D}\x{FEFF}]/u', '', $s);
        $s = preg_replace('/\s+/u', ' ', $s);

        return trim($s);
    }

    private function normalizeForSiteCompare(string $s): string
    {
        $s = $this->cleanSiteInput($s);

        return mb_strtolower($s, 'UTF-8');
    }

    private function resolveClientLocationByName(int $clientTableId, int $parentId, string $siteName): ?int
    {
        $siteName = $this->cleanSiteInput($siteName);
        if ($siteName === '') {
            return null;
        }

        $locations = $this->clientLocationsBelongingToTenant($parentId)
            ->where('client_locations.client_id', $clientTableId)
            ->get();

        if ($locations->isEmpty()) {
            return null;
        }

        $needle = $this->normalizeForSiteCompare($siteName);

        foreach ($locations as $loc) {
            $sn = $this->normalizeForSiteCompare((string) ($loc->site_name ?? ''));
            if ($sn !== '' && $sn === $needle) {
                return (int) $loc->id;
            }
        }

        foreach ($locations as $loc) {
            $label = trim((string) ($loc->site_name ?: $loc->location));
            $nl = $this->normalizeForSiteCompare($label);
            if ($nl !== '' && $nl === $needle) {
                return (int) $loc->id;
            }
        }

        foreach ($locations as $loc) {
            $subs = is_array($loc->sub_sites) ? $loc->sub_sites : [];
            foreach ($subs as $sub) {
                $subName = $this->cleanSiteInput((string) ($sub['sub_site_name'] ?? ''));
                if ($subName !== '' && $this->normalizeForSiteCompare($subName) === $needle) {
                    return (int) $loc->id;
                }
            }
        }

        foreach ($locations as $loc) {
            $locStr = (string) ($loc->location ?? '');
            if ($locStr !== '' && mb_stripos($locStr, $siteName, 0, 'UTF-8') !== false) {
                return (int) $loc->id;
            }
        }

        $partialIds = [];
        foreach ($locations as $loc) {
            foreach ($this->siteComparableStringsForLocation($loc) as $candidate) {
                $nc = $this->normalizeForSiteCompare($candidate);
                if ($nc === '' || mb_strlen($needle, 'UTF-8') < 2) {
                    continue;
                }
                if ($nc === $needle || str_contains($nc, $needle) || str_contains($needle, $nc)) {
                    $partialIds[(int) $loc->id] = true;
                }
            }
        }
        if (count($partialIds) === 1) {
            return (int) array_key_first($partialIds);
        }

        return null;
    }

    /**
     * @return array<int, string>
     */
    private function siteComparableStringsForLocation(ClientLocation $loc): array
    {
        $out = [];
        $sn = trim((string) ($loc->site_name ?? ''));
        if ($sn !== '') {
            $out[] = $sn;
        }
        $full = trim((string) ($loc->location ?? ''));
        if ($full !== '') {
            $out[] = $full;
            if (str_contains($full, ' - ')) {
                $parts = explode(' - ', $full, 2);
                if (isset($parts[1])) {
                    $out[] = trim($parts[1]);
                }
            }
        }
        $subs = is_array($loc->sub_sites) ? $loc->sub_sites : [];
        foreach ($subs as $sub) {
            $n = trim((string) ($sub['sub_site_name'] ?? ''));
            if ($n !== '') {
                $out[] = $n;
            }
        }

        return $out;
    }

    private function getCell(array $row, $colIndex): string
    {
        if ($colIndex === false || $colIndex === null) {
            return '';
        }
        $v = $row[$colIndex] ?? '';
        if ($v === null || $v === '') {
            return '';
        }
        if (is_int($v)) {
            return (string) $v;
        }
        if (is_float($v)) {
            return number_format($v, 0, '', '');
        }

        return is_scalar($v) ? trim((string) $v) : '';
    }

    private function parseDate($value): ?string
    {
        $value = trim((string) ($value ?? ''));
        if ($value === '') {
            return null;
        }
        $year = null;
        $month = null;
        $day = null;

        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $value, $m)) {
            $day = (int) $m[1];
            $month = (int) $m[2];
            $year = (int) $m[3];
        } elseif (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m)) {
            $year = (int) $m[1];
            $month = (int) $m[2];
            $day = (int) $m[3];
        } elseif (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $value, $m)) {
            $y = (int) $m[1];
            $a = (int) $m[2];
            $b = (int) $m[3];
            if ($a <= 12 && $b <= 31) {
                $year = $y;
                $month = $a;
                $day = $b;
            } elseif ($a <= 31 && $b <= 12) {
                $year = $y;
                $month = $b;
                $day = $a;
            }
        }

        if ($year !== null && $month >= 1 && $month <= 12 && $day >= 1 && $day <= 31) {
            if ($year > 2400) {
                $year -= 543;
            }

            return sprintf('%04d-%02d-%02d', $year, $month, $day);
        }

        return null;
    }
}
