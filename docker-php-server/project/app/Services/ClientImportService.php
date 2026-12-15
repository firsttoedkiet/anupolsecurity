<?php

namespace App\Services;

use App\Models\Client;
use App\Models\ClientLocation;
use App\Models\User;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ClientImportService
{
    /**
     * นำเข้าไซต์จากชีต "ไซต์" / "Sites" (แถวประเภท หลัก = ไซต์หลัก, ย่อย = ไซต์ย่อยภายใต้ชื่อไซต์หลักเดียวกัน)
     *
     * @return array{main: int, sub_groups: int}
     */
    public function importSitesFromSpreadsheet(Spreadsheet $spreadsheet, int $parentId): array
    {
        $sheet = $this->findSitesWorksheet($spreadsheet);
        if ($sheet === null) {
            return ['main' => 0, 'sub_groups' => 0];
        }

        $rows = $sheet->toArray();
        if (count($rows) < 2) {
            return ['main' => 0, 'sub_groups' => 0];
        }

        $header = array_map(function ($h) {
            $v = is_scalar($h) ? (string) $h : '';

            return trim(preg_replace('/^\xEF\xBB\xBF/', '', $v));
        }, $rows[0]);

        $cols = $this->mapSiteColumns($header);
        if ($cols['email'] === false || $cols['type'] === false || $cols['main_site_name'] === false) {
            return ['main' => 0, 'sub_groups' => 0];
        }

        $mainRows = [];
        $subRows = [];

        for ($i = 1; $i < count($rows); $i++) {
            $row = $rows[$i];
            $typeRaw = strtolower(trim((string) $this->getCell($row, $cols['type'])));
            $email = $this->normalizeEmail($this->getCell($row, $cols['email']));
            if ($email === '') {
                continue;
            }

            $isMain = in_array($typeRaw, ['หลัก', 'main', 'm'], true);
            $isSub = in_array($typeRaw, ['ย่อย', 'sub', 's'], true);
            if (! $isMain && ! $isSub) {
                continue;
            }

            $mainSiteName = trim((string) $this->getCell($row, $cols['main_site_name']));
            $subSiteName = $cols['sub_site_name'] !== false ? trim((string) $this->getCell($row, $cols['sub_site_name'])) : '';

            if ($isMain) {
                if ($mainSiteName === '') {
                    continue;
                }
                $mainRows[] = [
                    'email' => $email,
                    'site_name' => $mainSiteName,
                    'instruction' => $cols['instruction'] !== false ? trim((string) $this->getCell($row, $cols['instruction'])) : '',
                    'lat' => $this->nullableCoord($cols['latitude'] !== false ? $this->getCell($row, $cols['latitude']) : null),
                    'lng' => $this->nullableCoord($cols['longitude'] !== false ? $this->getCell($row, $cols['longitude']) : null),
                    'radius' => $this->nullableInt($cols['radius'] !== false ? $this->getCell($row, $cols['radius']) : null),
                ];
            } else {
                if ($mainSiteName === '' || $subSiteName === '') {
                    continue;
                }
                $subRows[] = [
                    'email' => $email,
                    'parent_main_site' => $mainSiteName,
                    'sub_site_name' => $subSiteName,
                    'instruction' => $cols['instruction'] !== false ? trim((string) $this->getCell($row, $cols['instruction'])) : '',
                    'lat' => $this->nullableCoord($cols['latitude'] !== false ? $this->getCell($row, $cols['latitude']) : null),
                    'lng' => $this->nullableCoord($cols['longitude'] !== false ? $this->getCell($row, $cols['longitude']) : null),
                    'radius' => $this->nullableInt($cols['radius'] !== false ? $this->getCell($row, $cols['radius']) : null),
                ];
            }
        }

        $mainCount = 0;
        foreach ($mainRows as $m) {
            $user = User::where('email', $m['email'])->where('parent_id', $parentId)->where('type', 'client')->first();
            if ($user === null) {
                continue;
            }
            $clientDetail = Client::where('user_id', $user->id)->first();
            if ($clientDetail === null) {
                continue;
            }

            $loc = ClientLocation::firstOrNew([
                'client_id' => $clientDetail->id,
                'site_name' => $m['site_name'],
            ]);
            $loc->parent_id = $parentId;
            $loc->location = $this->buildLocationString($clientDetail->address, $m['site_name']);
            if ($m['instruction'] !== '') {
                $loc->site_instruction = $m['instruction'];
            } elseif (! $loc->exists) {
                $loc->site_instruction = '';
            }
            if ($m['lat'] !== null) {
                $loc->latitude = $m['lat'];
            }
            if ($m['lng'] !== null) {
                $loc->longitude = $m['lng'];
            }
            if ($m['radius'] !== null) {
                $loc->radius = $m['radius'];
            }
            if (! $loc->exists) {
                $loc->sub_sites = [];
            }
            $loc->save();
            $mainCount++;
        }

        $subGrouped = [];
        foreach ($subRows as $s) {
            $key = $s['email'] . "\0" . $s['parent_main_site'];
            if (! isset($subGrouped[$key])) {
                $subGrouped[$key] = [];
            }
            $subGrouped[$key][] = $s;
        }

        $subGroupsApplied = 0;
        foreach ($subGrouped as $groupKey => $subs) {
            [$email, $parentMain] = explode("\0", $groupKey, 2);
            $user = User::where('email', $email)->where('parent_id', $parentId)->where('type', 'client')->first();
            if ($user === null) {
                continue;
            }
            $clientDetail = Client::where('user_id', $user->id)->first();
            if ($clientDetail === null) {
                continue;
            }
            $loc = ClientLocation::where('client_id', $clientDetail->id)->where('site_name', $parentMain)->first();
            if ($loc === null) {
                continue;
            }
            $built = [];
            foreach ($subs as $sub) {
                $built[] = [
                    'sub_site_name' => $sub['sub_site_name'],
                    'site_instruction' => $sub['instruction'],
                    'latitude' => $sub['lat'],
                    'longitude' => $sub['lng'],
                    'radius' => $sub['radius'],
                ];
            }
            $loc->sub_sites = $built;
            $loc->save();
            $subGroupsApplied++;
        }

        return ['main' => $mainCount, 'sub_groups' => $subGroupsApplied];
    }

    private function findSitesWorksheet(Spreadsheet $spreadsheet): ?Worksheet
    {
        foreach ($spreadsheet->getAllSheets() as $s) {
            if ($s->getSheetState() === Worksheet::SHEETSTATE_HIDDEN) {
                continue;
            }
            $t = trim($s->getTitle());
            if ($t === 'ไซต์' || strcasecmp($t, 'Sites') === 0) {
                return $s;
            }
        }
        foreach ($spreadsheet->getAllSheets() as $s) {
            if ($s->getSheetState() === Worksheet::SHEETSTATE_HIDDEN) {
                continue;
            }
            $firstRow = $s->rangeToArray('A1:' . $s->getHighestColumn() . '1', null, true, true, false)[0] ?? [];
            $hasType = in_array('ประเภท', $firstRow, true) || in_array('type', $firstRow, true);
            $hasMainSite = in_array('ชื่อไซต์หลัก', $firstRow, true) || in_array('main_site_name', $firstRow, true);
            $hasClientName = in_array('ชื่อ', $firstRow, true) || in_array('name', $firstRow, true);
            if ($hasType && $hasMainSite && ! $hasClientName) {
                return $s;
            }
        }

        return null;
    }

    /**
     * @return array<string, int|false>
     */
    private function mapSiteColumns(array $header): array
    {
        $col = fn ($th, $en) => (array_search($th, $header) !== false) ? array_search($th, $header) : array_search($en, $header);
        $radiusCol = $col('รัศมี(เมตร)', 'radius_m');
        if ($radiusCol === false) {
            $radiusCol = $col('รัศมี', 'radius');
        }

        return [
            'type' => $col('ประเภท', 'type'),
            'email' => $col('อีเมล', 'email'),
            'main_site_name' => $col('ชื่อไซต์หลัก', 'main_site_name'),
            'sub_site_name' => $col('ชื่อไซต์ย่อย', 'sub_site_name'),
            'instruction' => $col('คำแนะนำไซต์', 'site_instruction'),
            'latitude' => $col('ละติจูด', 'latitude'),
            'longitude' => $col('ลองจิจูด', 'longitude'),
            'radius' => $radiusCol,
        ];
    }

    private function getCell(array $row, $colIndex): string
    {
        if ($colIndex === false || $colIndex === null) {
            return '';
        }

        return $row[$colIndex] ?? '';
    }

    private function normalizeEmail($value): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        if (is_array($value)) {
            $value = $value[0] ?? '';
        }

        return strtolower(trim((string) $value));
    }

    private function nullableCoord($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_array($value)) {
            $value = $value[0] ?? null;
        }
        $s = trim((string) $value);
        if ($s === '') {
            return null;
        }

        return is_numeric($s) ? $s : null;
    }

    private function nullableInt($value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_array($value)) {
            $value = $value[0] ?? null;
        }
        if ($value === null || $value === '') {
            return null;
        }
        if (! is_numeric($value)) {
            return null;
        }

        return (int) round((float) $value);
    }

    /**
     * สอดคล้องกับ ClientController::buildLocationString
     */
    private function buildLocationString(?string $address, ?string $siteName): string
    {
        $address = trim($address ?? '');
        $siteName = trim($siteName ?? '');
        if ($address === '' && $siteName === '') {
            return '';
        }
        if ($siteName === '') {
            return $address;
        }

        return $address . ' - ' . $siteName;
    }
}
