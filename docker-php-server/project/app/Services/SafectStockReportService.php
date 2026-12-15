<?php

namespace App\Services;

use App\Models\SafectStockReport;
use App\Models\StockItem;
use App\Models\User;
use App\Repositories\SafectStockReportRepository;
use Carbon\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SafectStockReportService
{
    public const MAX_DAY_COLUMNS = 31;

    public function __construct(
        protected SafectStockReportRepository $repository,
    ) {
    }

    protected function stockItemReportLabel(StockItem $item): string
    {
        $name = trim((string) ($item->name ?? ''));
        $size = trim((string) ($item->size ?? ''));
        $label = $name;
        if ($size !== '') {
            $label = $label !== '' ? $label.' '.$size : $size;
        }
        $code = trim((string) ($item->equipment_code ?? ''));
        if ($code !== '') {
            $label = $label !== '' ? $label.' ('.$code.')' : $code;
        }

        return $label !== '' ? $label : '#'.$item->id;
    }

    /**
     * รายการแถวรายงานจากข้อมูลอุปกรณ์ทั้งหมดของ parent (คีย์ = id ของ stock_items)
     *
     * @return list<array{key: string, label: string}>
     */
    public function itemDefinitionsFromStock(int $parentId): array
    {
        $items = StockItem::query()
            ->where('parent_id', $parentId)
            ->orderBy('warehouse_id')
            ->orderBy('category_id')
            ->orderBy('name')
            ->orderBy('size')
            ->orderBy('id')
            ->get();

        $out = [];
        foreach ($items as $item) {
            $out[] = [
                'key' => (string) $item->id,
                'label' => $this->stockItemReportLabel($item),
            ];
        }

        return $out;
    }

    /**
     * ฟอร์มสร้าง/แก้ไข: รายการจาก stock รวมแถวเดิมที่ยังไม่มีใน stock
     *
     * @return list<array{key: string, label: string}>
     */
    public function itemDefinitionsForForm(int $parentId, ?SafectStockReport $existingReport = null): array
    {
        $defs = $this->itemDefinitionsFromStock($parentId);
        $keys = collect($defs)->pluck('key')->flip();

        if ($existingReport !== null) {
            foreach ($existingReport->rows()->orderBy('sort_order')->get() as $savedRow) {
                if (! $keys->has($savedRow->item_key)) {
                    $defs[] = [
                        'key' => $savedRow->item_key,
                        'label' => $savedRow->item_label ?? $savedRow->item_key,
                    ];
                    $keys[$savedRow->item_key] = true;
                }
            }
        }

        return $defs;
    }

    public function gregorianYearFromBe(int $yearBe): int
    {
        return $yearBe - 543;
    }

    public function effectiveDayCount(int $month, int $yearBe): int
    {
        $yearAd = $this->gregorianYearFromBe($yearBe);
        if (! checkdate($month, 1, $yearAd)) {
            return 0;
        }
        $daysInMonth = Carbon::createFromDate($yearAd, $month, 1)->daysInMonth;

        return min(self::MAX_DAY_COLUMNS, $daysInMonth);
    }

    /**
     * @return \Illuminate\Support\Collection<int, string>
     */
    public function getClientOptionsForParent(int $parentId)
    {
        return User::query()
            ->where('parent_id', $parentId)
            ->where('type', 'client')
            ->orderBy('name')
            ->pluck('name', 'id');
    }

    public function createReport(int $parentId, array $input): SafectStockReport
    {
        $header = $this->validateHeader($input, $parentId);
        $itemDefinitions = $this->itemDefinitionsForForm($parentId, null);
        if ($itemDefinitions === []) {
            throw ValidationException::withMessages([
                'rows' => [__('safect stock no stock items')],
            ]);
        }
        $normalized = $this->normalizeAllRows($input, $header['period_month'], $header['period_year_be'], $itemDefinitions);

        $report = $this->repository->create([
            'parent_id' => $parentId,
            'client_id' => $header['client_id'],
            'report_day' => $header['report_day'],
            'month' => $header['month'],
            'year_be' => $header['year_be'],
            'period_month' => $header['period_month'],
            'period_year_be' => $header['period_year_be'],
        ]);

        $this->persistRows($report, $normalized, $itemDefinitions);

        return $report->fresh()->load(['rows', 'client']);
    }

    public function updateReport(SafectStockReport $report, array $input): SafectStockReport
    {
        $header = $this->validateHeader($input, (int) $report->parent_id);
        $report->load('rows');
        $itemDefinitions = $this->itemDefinitionsForForm((int) $report->parent_id, $report);
        if ($itemDefinitions === []) {
            throw ValidationException::withMessages([
                'rows' => [__('safect stock no stock items')],
            ]);
        }
        $normalized = $this->normalizeAllRows($input, $header['period_month'], $header['period_year_be'], $itemDefinitions);

        $this->repository->update($report, [
            'client_id' => $header['client_id'],
            'report_day' => $header['report_day'],
            'month' => $header['month'],
            'year_be' => $header['year_be'],
            'period_month' => $header['period_month'],
            'period_year_be' => $header['period_year_be'],
        ]);

        $report->rows()->delete();
        $this->persistRows($report->fresh(), $normalized, $itemDefinitions);

        return $report->fresh()->load(['rows', 'client']);
    }

    /**
     * @param  array<string, array<string, mixed>>  $normalized
     * @param  list<array{key: string, label: string}>  $itemDefinitions
     */
    protected function persistRows(SafectStockReport $report, array $normalized, array $itemDefinitions): void
    {
        $order = 0;
        foreach ($itemDefinitions as $def) {
            $key = $def['key'];
            $row = $normalized[$key];
            $order++;
            $report->rows()->create([
                'sort_order' => $order,
                'item_key' => $key,
                'item_label' => $def['label'],
                'unit_price' => $row['unit_price'],
                'opening_stock' => $row['opening_stock'],
                'daily_quantities' => $row['daily_quantities'],
                'withdraw_amount' => $row['withdraw_amount'],
                'remarks' => $row['remarks'],
                'total_daily' => $row['total_daily'],
                'closing_balance' => $row['closing_balance'],
            ]);
        }
    }

    /**
     * สีแดงในตาราง: วันหยุดสุดสัปดาห์ตามปฏิทินเกรกอเรียน (อนาคต: นักขัตฤกษ์ไทยใน config ได้)
     */
    public function isCalendarRedDay(int $yearAd, int $month, int $day): bool
    {
        if (! checkdate($month, $day, $yearAd)) {
            return false;
        }

        return \Carbon\Carbon::createFromDate($yearAd, $month, $day)->isWeekend();
    }

    /**
     * @return array{client_id: int, report_day: int, month: int, year_be: int, period_month: int, period_year_be: int}
     */
    protected function validateHeader(array $input, int $parentId): array
    {
        $validator = Validator::make($input, [
            'client_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(function ($query) use ($parentId) {
                    $query->where('parent_id', $parentId)->where('type', 'client');
                }),
            ],
            'report_date' => 'required|date',
            'period_month' => 'required|integer|min:1|max:12',
            'period_year_be' => 'required|integer|min:2500|max:2700',
        ]);

        if ($validator->fails()) {
            throw ValidationException::withMessages($validator->errors()->toArray());
        }

        $v = $validator->validated();
        $issue = \Carbon\Carbon::parse($v['report_date'])->startOfDay();
        $periodYearAd = $this->gregorianYearFromBe((int) $v['period_year_be']);
        if (! checkdate((int) $v['period_month'], 1, $periodYearAd)) {
            throw ValidationException::withMessages([
                'period_year_be' => [__('safect stock invalid calendar date')],
            ]);
        }

        return [
            'client_id' => (int) $v['client_id'],
            'report_day' => (int) $issue->day,
            'month' => (int) $issue->month,
            'year_be' => (int) $issue->year + 543,
            'period_month' => (int) $v['period_month'],
            'period_year_be' => (int) $v['period_year_be'],
        ];
    }

    /**
     * @param  list<array{key: string, label: string}>  $itemDefinitions
     * @return array<string, array{unit_price: float, opening_stock: int, withdraw_amount: int, remarks: ?string, daily_quantities: array<string, int>, total_daily: int, closing_balance: int}>
     */
    protected function normalizeAllRows(array $input, int $month, int $yearBe, array $itemDefinitions): array
    {
        $effectiveDays = $this->effectiveDayCount($month, $yearBe);
        $rules = [];
        foreach ($itemDefinitions as $def) {
            $key = $def['key'];
            $rules['rows.'.$key.'.unit_price'] = 'nullable|numeric|min:0|max:99999999.99';
            $rules['rows.'.$key.'.opening_stock'] = 'nullable|integer|min:0|max:999999';
            $rules['rows.'.$key.'.withdraw_amount'] = 'nullable|integer|min:0|max:999999';
            $rules['rows.'.$key.'.remarks'] = 'nullable|string|max:2000';
            for ($d = 1; $d <= self::MAX_DAY_COLUMNS; $d++) {
                $rules['rows.'.$key.'.daily.'.$d] = 'nullable|integer|min:0|max:999999';
            }
        }

        $validator = Validator::make($input, $rules);
        if ($validator->fails()) {
            throw ValidationException::withMessages($validator->errors()->toArray());
        }

        $rowsIn = is_array($input['rows'] ?? null) ? $input['rows'] : [];
        $out = [];

        foreach ($itemDefinitions as $def) {
            $key = $def['key'];
            $raw = is_array($rowsIn[$key] ?? null) ? $rowsIn[$key] : [];
            $dailyIn = is_array($raw['daily'] ?? null) ? $raw['daily'] : [];

            $unitPrice = round((float) ($raw['unit_price'] ?? 0), 2);
            $opening = (int) ($raw['opening_stock'] ?? 0);
            $withdraw = (int) ($raw['withdraw_amount'] ?? 0);
            $remarks = $this->sanitizeNullableString($raw['remarks'] ?? null, 2000);

            $dailyQuantities = [];
            $sum = 0;
            for ($d = 1; $d <= self::MAX_DAY_COLUMNS; $d++) {
                $val = (int) ($dailyIn[$d] ?? $dailyIn[(string) $d] ?? 0);
                if ($d > $effectiveDays) {
                    $val = 0;
                }
                $dailyQuantities[(string) $d] = $val;
                if ($d <= $effectiveDays) {
                    $sum += $val;
                }
            }

            $closing = $opening - $sum - $withdraw;

            $out[$key] = [
                'unit_price' => $unitPrice,
                'opening_stock' => $opening,
                'withdraw_amount' => $withdraw,
                'remarks' => $remarks,
                'daily_quantities' => $dailyQuantities,
                'total_daily' => $sum,
                'closing_balance' => $closing,
            ];
        }

        return $out;
    }

    protected function sanitizeNullableString(?string $value, int $maxLen): ?string
    {
        if ($value === null) {
            return null;
        }
        $t = trim(strip_tags($value));
        if ($t === '') {
            return null;
        }

        return mb_substr($t, 0, $maxLen);
    }
}
