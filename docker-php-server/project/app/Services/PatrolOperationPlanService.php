<?php

namespace App\Services;

use App\Models\PatrolOperationPlan;
use App\Models\PatrolOperationPlanRow;
use App\Models\User;
use App\Repositories\PatrolOperationPlanRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PatrolOperationPlanService
{
    public function __construct(
        protected PatrolOperationPlanRepository $repository,
        protected SafectStockReportService $calendar,
        protected PatrolOperationPlanSignatureImageService $signatureImageService,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function validateAndNormalizeHeader(array $input): array
    {
        $validator = Validator::make($input, array_merge([
            'period_month' => 'required|integer|min:1|max:12',
            'period_year_be' => 'required|integer|min:2500|max:2700',
            'prepared_by_name' => 'nullable|string|max:255',
            'prepared_at' => 'nullable|date',
            'approved_by_name' => 'nullable|string|max:255',
            'approved_at' => 'nullable|date',
        ], PatrolOperationPlanSignatureImageService::requestValidationRules()));

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $d = $validator->validated();

        return [
            'period_month' => (int) $d['period_month'],
            'period_year_be' => (int) $d['period_year_be'],
            'prepared_by_name' => $this->sanitizeNullableString($d['prepared_by_name'] ?? null),
            'prepared_at' => $d['prepared_at'] ?? null,
            'approved_by_name' => $this->sanitizeNullableString($d['approved_by_name'] ?? null),
            'approved_at' => $d['approved_at'] ?? null,
        ];
    }

    /**
     * @return list<array{client_id: int|null, unit_name: string, day_cells: array<int|string, string>}>
     */
    public function normalizeRows(array $input, int $periodMonth, int $periodYearBe, int $parentId): array
    {
        $effective = $this->calendar->effectiveDayCount($periodMonth, $periodYearBe);
        $rowsIn = $input['rows'] ?? [];
        if (! is_array($rowsIn)) {
            throw ValidationException::withMessages(['rows' => [__('patrol operation plan invalid rows')]]);
        }

        $clientRule = Rule::exists('users', 'id')->where(function ($query) use ($parentId) {
            $query->where('parent_id', $parentId)->where('type', 'client');
        });

        $out = [];
        foreach ($rowsIn as $row) {
            if (! is_array($row)) {
                continue;
            }
            $clientId = null;
            if (isset($row['client_id']) && $row['client_id'] !== '' && $row['client_id'] !== null) {
                $clientId = (int) $row['client_id'];
            }

            $unit = '';
            if ($clientId !== null) {
                $validator = Validator::make(
                    ['client_id' => $clientId],
                    ['client_id' => ['integer', $clientRule]]
                );
                if ($validator->fails()) {
                    throw ValidationException::withMessages([
                        'rows' => [__('patrol operation plan invalid client')],
                    ]);
                }
                $name = User::query()->whereKey($clientId)->value('name');
                $unit = $name !== null ? mb_substr(trim(strip_tags((string) $name)), 0, 255) : '';
            } else {
                $unit = isset($row['unit_name']) ? trim(strip_tags((string) $row['unit_name'])) : '';
            }

            if ($clientId === null && $unit === '') {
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
            $out[] = ['client_id' => $clientId, 'unit_name' => $unit, 'day_cells' => $cells];
        }

        $nonEmpty = array_filter($out, fn (array $r) => $r['client_id'] !== null || $r['unit_name'] !== '');
        if ($nonEmpty === []) {
            throw ValidationException::withMessages([
                'rows' => [__('patrol operation plan at least one unit')],
            ]);
        }

        return $out;
    }

    public function createPlan(int $parentId, Request $request): PatrolOperationPlan
    {
        $input = $request->all();
        $header = $this->validateAndNormalizeHeader($input);
        $rows = $this->normalizeRows($input, $header['period_month'], $header['period_year_be'], $parentId);

        $plan = $this->repository->create([
            'parent_id' => $parentId,
            'period_month' => $header['period_month'],
            'period_year_be' => $header['period_year_be'],
            'prepared_by_name' => $header['prepared_by_name'],
            'prepared_at' => $header['prepared_at'],
            'approved_by_name' => $header['approved_by_name'],
            'approved_at' => $header['approved_at'],
        ]);

        $this->persistRows($plan, $rows);

        $plan->refresh();
        $this->signatureImageService->syncInlineSignatures($plan, $request);

        return $plan->fresh()->load(['rows.client']);
    }

    public function updatePlan(PatrolOperationPlan $plan, Request $request): PatrolOperationPlan
    {
        $input = $request->all();
        $header = $this->validateAndNormalizeHeader($input);
        $rows = $this->normalizeRows($input, $header['period_month'], $header['period_year_be'], (int) $plan->parent_id);

        $this->repository->update($plan, [
            'period_month' => $header['period_month'],
            'period_year_be' => $header['period_year_be'],
            'prepared_by_name' => $header['prepared_by_name'],
            'prepared_at' => $header['prepared_at'],
            'approved_by_name' => $header['approved_by_name'],
            'approved_at' => $header['approved_at'],
        ]);

        $plan->rows()->delete();
        $plan->refresh();
        $this->persistRows($plan, $rows);

        $plan->refresh();
        $this->signatureImageService->syncInlineSignatures($plan, $request);

        return $plan->fresh()->load(['rows.client']);
    }

    /**
     * @param  list<array{client_id: int|null, unit_name: string, day_cells: array<int|string, string>}>  $rows
     */
    protected function persistRows(PatrolOperationPlan $plan, array $rows): void
    {
        $order = 0;
        foreach ($rows as $r) {
            if (($r['client_id'] ?? null) === null && ($r['unit_name'] ?? '') === '') {
                continue;
            }
            PatrolOperationPlanRow::query()->create([
                'patrol_operation_plan_id' => $plan->id,
                'client_id' => $r['client_id'],
                'sort_order' => $order++,
                'unit_name' => $r['unit_name'],
                'day_cells' => $r['day_cells'],
            ]);
        }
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
