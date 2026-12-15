<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\CheckInLocationRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CheckInLocationImportService
{
    public function __construct(
        protected CheckInLocationService $locationService,
        protected CheckInLocationRepository $repository
    ) {
    }

    /**
     * @return array{error?: string, created_list?: array, updated_list?: array, failed_list?: array, created_count?: int, updated_count?: int, failed_count?: int}
     */
    public function importFromFile(UploadedFile $file, int $parentId, bool $updateExisting): array
    {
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

        $col = function ($th, $en) use ($header) {
            $i = array_search($th, $header, true);
            if ($i !== false) {
                return $i;
            }
            $enLower = strtolower($en);
            foreach ($header as $idx => $h) {
                if (strtolower(trim((string) $h)) === $enLower) {
                    return $idx;
                }
            }

            return false;
        };
        $cols = [
            'name' => $col('ชื่อ', 'name'),
            'instruction' => $col('คำอธิบาย', 'instruction'),
            'latitude' => $col('ละติจูด', 'latitude'),
            'longitude' => $col('ลองจิจูด', 'longitude'),
            'radius' => $col('รัศมี (เมตร)', 'radius'),
            'is_active' => $col('สถานะ', 'is_active'),
            'sort_order' => $col('ลำดับ', 'sort_order'),
            'assigned_emails' => $col('อีเมลมอบหมาย (คั่นด้วยจุลภาค)', 'assigned_emails'),
            'responsible_emails' => $col('อีเมลผู้รับผิดชอบ (คั่นด้วยจุลภาค)', 'responsible_emails'),
            'team_leader_email' => $col('อีเมลหัวหน้าชุด', 'team_leader_email'),
            'deputy_team_leader_email' => $col('อีเมลรองหัวหน้าชุด', 'deputy_team_leader_email'),
        ];
        if ($cols['radius'] === false) {
            $idx = array_search('รัศมี', $header, true);
            $cols['radius'] = $idx !== false ? $idx : false;
        }

        if ($cols['name'] === false || $cols['latitude'] === false || $cols['longitude'] === false || $cols['radius'] === false) {
            return ['error' => __('Excel must have columns: ชื่อ, ละติจูด, ลองจิจูด, รัศมี (เมตร) (or name, latitude, longitude, radius).')];
        }

        $assignableUsers = $this->getAssignableUsersForParent($parentId);

        $createdList = [];
        $updatedList = [];
        $failedList = [];

        for ($i = 1; $i < count($rows); $i++) {
            $row = $rows[$i];
            if (! is_array($row) || count($row) < 2) {
                continue;
            }

            $get = function ($key) use ($row, $cols) {
                $idx = $cols[$key];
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

            $name = $get('name');
            $latRaw = $get('latitude');
            $lngRaw = $get('longitude');
            $radiusRaw = $get('radius');

            if ($name === '' && $latRaw === '' && $lngRaw === '' && $radiusRaw === '') {
                continue;
            }

            $rowNum = $i + 1;

            $instruction = $get('instruction') !== '' ? strip_tags($get('instruction')) : null;
            $sortOrderRaw = $get('sort_order');
            $sortOrderRaw = $sortOrderRaw === '' ? null : $sortOrderRaw;

            $validator = Validator::make([
                'name' => $name,
                'instruction' => $instruction,
                'latitude' => $this->normalizeCoordinate($latRaw),
                'longitude' => $this->normalizeCoordinate($lngRaw),
                'radius' => $radiusRaw,
                'sort_order' => $sortOrderRaw,
            ], [
                'name' => 'required|string|max:255',
                'instruction' => 'nullable|string',
                'latitude' => 'required|numeric|between:-90,90',
                'longitude' => 'required|numeric|between:-180,180',
                'radius' => 'required|numeric|min:1|max:5000',
                'sort_order' => 'nullable|integer|min:0',
            ]);

            if ($validator->fails()) {
                $failedList[] = [
                    'name' => $name,
                    'detail' => '',
                    'reason' => __('Row :row: :message', ['row' => $rowNum, 'message' => $validator->errors()->first()]),
                ];
                continue;
            }

            $validated = $validator->validated();
            $validated['latitude'] = (float) $validated['latitude'];
            $validated['longitude'] = (float) $validated['longitude'];
            $validated['radius'] = (int) round((float) $validated['radius']);
            $validated['is_active'] = $this->parseIsActive($cols['is_active'] !== false ? $get('is_active') : '');
            $validated['sort_order'] = array_key_exists('sort_order', $validated) && $validated['sort_order'] !== null
                ? (int) $validated['sort_order']
                : 0;

            $assignedIds = $this->resolveEmailsToUserIds($assignableUsers, $this->splitEmails($cols['assigned_emails'] !== false ? $get('assigned_emails') : ''));
            $responsibleIds = $this->resolveEmailsToUserIds($assignableUsers, $this->splitEmails($cols['responsible_emails'] !== false ? $get('responsible_emails') : ''));

            $unknownAssigned = $this->unknownEmails($assignableUsers, $this->splitEmails($cols['assigned_emails'] !== false ? $get('assigned_emails') : ''));
            $unknownResponsible = $this->unknownEmails($assignableUsers, $this->splitEmails($cols['responsible_emails'] !== false ? $get('responsible_emails') : ''));

            $teamLeaderEmailRaw = $cols['team_leader_email'] !== false ? trim($get('team_leader_email')) : '';
            $deputyLeaderEmailRaw = $cols['deputy_team_leader_email'] !== false ? trim($get('deputy_team_leader_email')) : '';
            $unknownTeamLeader = $teamLeaderEmailRaw !== '' ? $this->unknownEmails($assignableUsers, [$teamLeaderEmailRaw]) : [];
            $unknownDeputyLeader = $deputyLeaderEmailRaw !== '' ? $this->unknownEmails($assignableUsers, [$deputyLeaderEmailRaw]) : [];

            if (! empty($unknownAssigned) || ! empty($unknownResponsible) || ! empty($unknownTeamLeader) || ! empty($unknownDeputyLeader)) {
                $parts = [];
                if (! empty($unknownAssigned)) {
                    $parts[] = __('Unknown assign emails: :emails', ['emails' => implode(', ', $unknownAssigned)]);
                }
                if (! empty($unknownResponsible)) {
                    $parts[] = __('Unknown responsible emails: :emails', ['emails' => implode(', ', $unknownResponsible)]);
                }
                if (! empty($unknownTeamLeader)) {
                    $parts[] = __('Unknown team leader email: :emails', ['emails' => implode(', ', $unknownTeamLeader)]);
                }
                if (! empty($unknownDeputyLeader)) {
                    $parts[] = __('Unknown deputy team leader email: :emails', ['emails' => implode(', ', $unknownDeputyLeader)]);
                }
                $failedList[] = [
                    'name' => $name,
                    'detail' => '',
                    'reason' => __('Row :row: :message', ['row' => $rowNum, 'message' => implode(' ', $parts)]),
                ];
                continue;
            }

            $teamLeaderUserId = null;
            if ($teamLeaderEmailRaw !== '') {
                $idsT = $this->resolveEmailsToUserIds($assignableUsers, [$teamLeaderEmailRaw]);
                $teamLeaderUserId = $idsT[0] ?? null;
            }
            $deputyTeamLeaderUserId = null;
            if ($deputyLeaderEmailRaw !== '') {
                $idsD = $this->resolveEmailsToUserIds($assignableUsers, [$deputyLeaderEmailRaw]);
                $deputyTeamLeaderUserId = $idsD[0] ?? null;
            }
            if ($teamLeaderUserId !== null && $deputyTeamLeaderUserId !== null && $teamLeaderUserId === $deputyTeamLeaderUserId) {
                $failedList[] = [
                    'name' => $name,
                    'detail' => '',
                    'reason' => __('Row :row: :message', ['row' => $rowNum, 'message' => __('The deputy head cannot be the same person as the team leader.')]),
                ];
                continue;
            }

            $existing = $this->repository->findByParentIdAndName($parentId, $name);

            try {
                if ($existing) {
                    if (! $updateExisting) {
                        $failedList[] = [
                            'name' => $name,
                            'detail' => '',
                            'reason' => __('Row :row: :message', ['row' => $rowNum, 'message' => __('Location name already exists.')]),
                        ];
                        continue;
                    }
                    DB::transaction(function () use ($existing, $validated, $parentId, $assignedIds, $responsibleIds, $teamLeaderUserId, $deputyTeamLeaderUserId) {
                        $data = [
                            'instruction' => $validated['instruction'] ?? null,
                            'latitude' => $validated['latitude'],
                            'longitude' => $validated['longitude'],
                            'radius' => $validated['radius'],
                            'is_active' => $validated['is_active'],
                            'sort_order' => $validated['sort_order'],
                            'team_leader_user_id' => $teamLeaderUserId,
                            'deputy_team_leader_user_id' => $deputyTeamLeaderUserId,
                        ];
                        $this->locationService->updateLocation($existing, $data);
                        $this->locationService->syncAssignedUsers($existing, $parentId, $assignedIds);
                        $this->locationService->syncResponsibleUsers($existing, $parentId, $responsibleIds);
                    });
                    $updatedList[] = [
                        'name' => $name,
                        'detail' => $validated['latitude'] . ', ' . $validated['longitude'],
                    ];
                } else {
                    DB::transaction(function () use ($validated, $parentId, $assignedIds, $responsibleIds, $teamLeaderUserId, $deputyTeamLeaderUserId) {
                        $createPayload = array_merge($validated, [
                            'team_leader_user_id' => $teamLeaderUserId,
                            'deputy_team_leader_user_id' => $deputyTeamLeaderUserId,
                        ]);
                        $location = $this->locationService->createLocation($parentId, $createPayload);
                        $this->locationService->syncAssignedUsers($location, $parentId, $assignedIds);
                        $this->locationService->syncResponsibleUsers($location, $parentId, $responsibleIds);
                    });
                    $createdList[] = [
                        'name' => $name,
                        'detail' => $validated['latitude'] . ', ' . $validated['longitude'],
                    ];
                }
            } catch (\Throwable $e) {
                $failedList[] = [
                    'name' => $name,
                    'detail' => '',
                    'reason' => __('Row :row: :message', ['row' => $rowNum, 'message' => $e->getMessage()]),
                ];
            }
        }

        $passedList = array_merge($createdList, $updatedList);

        return [
            'passed_count' => count($passedList),
            'created_count' => count($createdList),
            'updated_count' => count($updatedList),
            'failed_count' => count($failedList),
            'passed_list' => $passedList,
            'created_list' => $createdList,
            'updated_list' => $updatedList,
            'failed_list' => $failedList,
        ];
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
                $firstRow = $s->rangeToArray('A1:' . $s->getHighestColumn() . '1', null, true, true, false)[0] ?? [];
                $firstRowNorm = array_map(function ($c) {
                    return strtolower(trim((string) ($c ?? '')));
                }, $firstRow);
                if (in_array('ชื่อ', $firstRow, true) || in_array('name', $firstRowNorm, true)) {
                    $dataSheet = $s;
                    break;
                }
            }
            $sheet = $dataSheet ?? $spreadsheet->getActiveSheet();

            return $sheet->toArray();
        }

        if ($extension === 'csv' || $extension === 'txt') {
            $lines = file($path);
            if ($lines === false) {
                return [];
            }

            return array_map('str_getcsv', $lines);
        }

        return [];
    }

    private function normalizeCoordinate(string $raw): string
    {
        $raw = trim(str_replace(',', '.', $raw));

        return $raw;
    }

    private function parseIsActive(string $raw): bool
    {
        $v = mb_strtolower(trim($raw));
        if ($v === '') {
            return true;
        }
        $inactive = ['0', 'no', 'false', 'inactive', 'n', 'ไม่', 'ไม่ใช้งาน', 'off'];
        if (in_array($v, $inactive, true)) {
            return false;
        }
        $active = ['1', 'yes', 'true', 'active', 'y', 'ใช่', 'ใช้งาน', 'on'];
        if (in_array($v, $active, true)) {
            return true;
        }

        return true;
    }

    /**
     * @return array<int, string>
     */
    private function splitEmails(string $raw): array
    {
        if (trim($raw) === '') {
            return [];
        }
        $parts = preg_split('/[,;]/u', $raw) ?: [];

        return array_values(array_filter(array_map('trim', $parts)));
    }

    /**
     * @return \Illuminate\Support\Collection<int, User>
     */
    private function getAssignableUsersForParent(int $parentId, array $types = [
        'owner',
        'manager',
        'security guard',
        'finance',
        'marketing',
        'purchasing',
        'resource',
        'operations',
        'hr',
        'patrol',
    ])
    {
        return User::where(function ($q) use ($parentId) {
            $q->where('parent_id', $parentId)->orWhere('id', $parentId);
        })
            ->whereIn('type', $types)
            ->get(['id', 'email', 'name']);
    }

    /**
     * @param \Illuminate\Support\Collection<int, User> $assignableUsers
     * @param array<int, string> $emails
     * @return array<int, int>
     */
    private function resolveEmailsToUserIds($assignableUsers, array $emails): array
    {
        if (empty($emails)) {
            return [];
        }
        $ids = [];
        foreach ($emails as $want) {
            $wantLower = mb_strtolower($want);
            $found = $assignableUsers->first(function (User $u) use ($wantLower) {
                return strtolower((string) $u->email) === $wantLower;
            });
            if ($found) {
                $ids[] = (int) $found->id;
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * @param \Illuminate\Support\Collection<int, User> $assignableUsers
     * @param array<int, string> $emails
     * @return array<int, string>
     */
    private function unknownEmails($assignableUsers, array $emails): array
    {
        if (empty($emails)) {
            return [];
        }
        $unknown = [];
        foreach ($emails as $want) {
            $wantLower = mb_strtolower($want);
            $found = $assignableUsers->first(function (User $u) use ($wantLower) {
                return strtolower((string) $u->email) === $wantLower;
            });
            if (! $found) {
                $unknown[] = $want;
            }
        }

        return $unknown;
    }
}
