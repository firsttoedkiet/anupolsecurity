<?php

namespace App\Services;

use App\Models\ClientLocation;
use App\Models\PatrolOperationRecord;
use App\Models\PatrolOperationRecordRow;
use App\Models\User;
use App\Repositories\PatrolOperationRecordRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class PatrolOperationRecordService
{
    public function __construct(
        protected PatrolOperationRecordRepository $repository,
        protected SafectStockReportService $calendar,
        protected PatrolOperationRecordSignatureImageService $signatureImageService,
        protected PatrolWorkService $patrolWorkService,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function validateAndNormalizeHeader(array $input, int $parentId): array
    {
        $validator = Validator::make($input, array_merge([
            'period_month' => 'required|integer|min:1|max:12',
            'period_year_be' => 'required|integer|min:2500|max:2700',
            'prepared_user_id' => 'nullable|integer',
            'prepared_by_name' => 'nullable|string|max:255',
            'prepared_at' => 'nullable|date',
            'approved_by_name' => 'nullable|string|max:255',
            'approved_at' => 'nullable|date',
        ], PatrolOperationRecordSignatureImageService::requestValidationRules()));

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $d = $validator->validated();

        $preparedUserId = null;
        if (isset($d['prepared_user_id']) && $d['prepared_user_id'] !== '' && $d['prepared_user_id'] !== null) {
            $preparedUserId = (int) $d['prepared_user_id'];
            if (! $this->patrolWorkService->isPatrolRoleUserForParent($parentId, $preparedUserId)) {
                throw ValidationException::withMessages([
                    'prepared_user_id' => [__('patrol operation record invalid preparer')],
                ]);
            }
        }

        $preparedByName = $this->sanitizeNullableString($d['prepared_by_name'] ?? null);
        if ($preparedUserId !== null) {
            $name = User::query()->whereKey($preparedUserId)->value('name');
            if ($name !== null) {
                $preparedByName = mb_substr(trim(strip_tags((string) $name)), 0, 255);
            }
        }

        return [
            'period_month' => (int) $d['period_month'],
            'period_year_be' => (int) $d['period_year_be'],
            'prepared_user_id' => $preparedUserId,
            'prepared_by_name' => $preparedByName,
            'prepared_at' => $d['prepared_at'] ?? null,
            'approved_by_name' => $this->sanitizeNullableString($d['approved_by_name'] ?? null),
            'approved_at' => $d['approved_at'] ?? null,
        ];
    }

    /**
     * @return list<array{client_location_id: int|null, unit_name: string, day_cells: array<int|string, string>}>
     */
    public function normalizeRows(array $input, int $periodMonth, int $periodYearBe, int $parentId): array
    {
        $effective = $this->calendar->effectiveDayCount($periodMonth, $periodYearBe);
        $rowsIn = $input['rows'] ?? [];
        if (! is_array($rowsIn)) {
            throw ValidationException::withMessages(['rows' => [__('patrol operation record invalid rows')]]);
        }

        $out = [];
        foreach ($rowsIn as $row) {
            if (! is_array($row)) {
                continue;
            }
            $locationId = null;
            if (isset($row['client_location_id']) && $row['client_location_id'] !== '' && $row['client_location_id'] !== null) {
                $locationId = (int) $row['client_location_id'];
            }

            $unit = '';
            if ($locationId !== null) {
                if (! $this->clientLocationBelongsToParent($locationId, $parentId)) {
                    throw ValidationException::withMessages([
                        'rows' => [__('patrol operation record invalid site')],
                    ]);
                }
                $loc = ClientLocation::query()
                    ->with('client.users:id,name')
                    ->find($locationId);
                $unit = $loc !== null
                    ? mb_substr(trim(strip_tags($loc->mainSiteShortLabel())), 0, 255)
                    : '';
            } else {
                $unit = isset($row['unit_name']) ? trim(strip_tags((string) $row['unit_name'])) : '';
            }

            if ($locationId === null && $unit === '') {
                continue;
            }

            $dayIn = $row['day'] ?? $row['days'] ?? [];
            if (! is_array($dayIn)) {
                $dayIn = [];
            }
            $cells = [];
            for ($d = 1; $d <= SafectStockReportService::MAX_DAY_COLUMNS; $d++) {
                if ($d > $effective) {
                    $cells[$d] = '';

                    continue;
                }
                $raw = $dayIn[$d] ?? $dayIn[(string) $d] ?? '';
                $cells[$d] = $this->sanitizeCell((string) $raw);
            }
            $out[] = [
                'client_location_id' => $locationId,
                'unit_name' => $unit,
                'day_cells' => $cells,
            ];
        }

        $nonEmpty = array_filter($out, fn (array $r) => $r['client_location_id'] !== null || $r['unit_name'] !== '');
        if ($nonEmpty === []) {
            throw ValidationException::withMessages([
                'rows' => [__('patrol operation record at least one unit')],
            ]);
        }

        return $out;
    }

    public function createRecord(int $parentId, Request $request): PatrolOperationRecord
    {
        $input = $request->all();
        $header = $this->validateAndNormalizeHeader($input, $parentId);
        $rows = $this->normalizeRows($input, $header['period_month'], $header['period_year_be'], $parentId);

        $record = $this->repository->create([
            'parent_id' => $parentId,
            'period_month' => $header['period_month'],
            'period_year_be' => $header['period_year_be'],
            'prepared_user_id' => $header['prepared_user_id'],
            'prepared_by_name' => $header['prepared_by_name'],
            'prepared_at' => $header['prepared_at'],
            'approved_by_name' => $header['approved_by_name'],
            'approved_at' => $header['approved_at'],
        ]);

        $this->persistRows($record, $rows);

        $record->refresh();
        $this->signatureImageService->syncInlineSignatures($record, $request);

        return $record->fresh()->load(['rows.clientLocation.client.users']);
    }

    public function updateRecord(PatrolOperationRecord $record, Request $request): PatrolOperationRecord
    {
        $input = $request->all();
        $header = $this->validateAndNormalizeHeader($input, (int) $record->parent_id);
        $rows = $this->normalizeRows($input, $header['period_month'], $header['period_year_be'], (int) $record->parent_id);

        $this->repository->update($record, [
            'period_month' => $header['period_month'],
            'period_year_be' => $header['period_year_be'],
            'prepared_user_id' => $header['prepared_user_id'],
            'prepared_by_name' => $header['prepared_by_name'],
            'prepared_at' => $header['prepared_at'],
            'approved_by_name' => $header['approved_by_name'],
            'approved_at' => $header['approved_at'],
        ]);

        $record->rows()->delete();
        $record->refresh();
        $this->persistRows($record, $rows);

        $record->refresh();
        $this->signatureImageService->syncInlineSignatures($record, $request);

        return $record->fresh()->load(['rows.clientLocation.client.users']);
    }

    /**
     * @param  list<array{client_location_id: int|null, unit_name: string, day_cells: array<int|string, string>}>  $rows
     */
    protected function persistRows(PatrolOperationRecord $record, array $rows): void
    {
        $order = 0;
        foreach ($rows as $r) {
            if (($r['client_location_id'] ?? null) === null && ($r['unit_name'] ?? '') === '') {
                continue;
            }
            PatrolOperationRecordRow::query()->create([
                'patrol_operation_record_id' => $record->id,
                'client_location_id' => $r['client_location_id'],
                'sort_order' => $order++,
                'unit_name' => $r['unit_name'],
                'day_cells' => $r['day_cells'],
            ]);
        }
    }

    protected function clientLocationBelongsToParent(int $locationId, int $parentId): bool
    {
        return ClientLocation::query()
            ->whereKey($locationId)
            ->whereHas('client', fn ($q) => $q->where('parent_id', $parentId))
            ->exists();
    }

    protected function sanitizeNullableString(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return mb_substr(trim(strip_tags($value)), 0, 255);
    }

    protected function sanitizeCell(string $value): string
    {
        $v = trim(strip_tags($value));

        return mb_substr($v, 0, 32);
    }
}
