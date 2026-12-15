<?php

namespace App\Services;

use App\Models\VendorEvaluationRecord;
use App\Models\VendorSelection;
use App\Repositories\VendorEvaluationRecordRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as ValidatorInstance;

class VendorEvaluationRecordService
{
    public const WEIGHT_QUALITY = 30;

    public const WEIGHT_DELIVERY = 40;

    public const WEIGHT_PRICE = 30;

    public function __construct(
        protected VendorEvaluationRecordRepository $repository
    ) {
    }

    public function findForParent(int $id, int $parentId): ?VendorEvaluationRecord
    {
        return $this->repository->findForParent($id, $parentId);
    }

    /**
     * @return LengthAwarePaginator<int, VendorEvaluationRecord>
     */
    public function paginateForIndex(int $parentId): LengthAwarePaginator
    {
        return $this->repository->paginateForParent($parentId);
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, VendorSelection>
     */
    public function vendorSelectionsForLink(int $parentId)
    {
        return $this->repository->vendorSelectionsForLink($parentId);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function validateStore(array $data, int $parentId): ValidatorInstance
    {
        return $this->makeValidator($this->preparePayload($data, $parentId));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function validateUpdate(array $data, int $parentId): ValidatorInstance
    {
        return $this->makeValidator($this->preparePayload($data, $parentId));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function preparePayload(array $data, int $parentId): array
    {
        $data['lines'] = $this->buildLinesFromRequest($data['lines'] ?? [], $parentId);

        return $data;
    }

    /**
     * @param  array<int|string, mixed>  $rows
     * @return array<int, array<string, mixed>>
     */
    protected function buildLinesFromRequest(array $rows, int $parentId): array
    {
        $out = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $line = $this->normalizeSingleLine($row, $parentId);
            if ($line === null) {
                continue;
            }
            $out[] = $line;
        }

        return array_values($out);
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>|null
     */
    public function normalizeSingleLine(array $row, int $parentId): ?array
    {
        $name = strip_tags(trim((string) ($row['company_name'] ?? '')));
        if ($name === '') {
            return null;
        }

        $d = max(0, (int) ($row['deliveries_count'] ?? 0));
        $q = max(0, (int) ($row['quality_pass_count'] ?? 0));
        $on = max(0, (int) ($row['delivery_ontime_count'] ?? 0));
        $ps = max(0, (int) ($row['price_stable_count'] ?? 0));

        $vid = null;
        $rawVs = $row['vendor_selection_id'] ?? null;
        if ($rawVs !== null && $rawVs !== '' && (int) $rawVs > 0) {
            $exists = VendorSelection::query()
                ->where('parent_id', $parentId)
                ->where('id', (int) $rawVs)
                ->exists();
            if ($exists) {
                $vid = (int) $rawVs;
            }
        }

        $products = isset($row['products_services']) ? strip_tags(trim((string) $row['products_services'])) : '';
        $remarks = isset($row['remarks']) ? strip_tags(trim((string) $row['remarks'])) : '';

        $scores = $this->computeLineScores($d, $q, $on, $ps);

        return [
            'vendor_selection_id' => $vid,
            'company_name' => $name,
            'products_services' => $products !== '' ? $products : null,
            'deliveries_count' => $d,
            'quality_pass_count' => $q,
            'delivery_ontime_count' => $on,
            'price_stable_count' => $ps,
            'quality_score' => $scores['quality_score'],
            'delivery_score' => $scores['delivery_score'],
            'price_score' => $scores['price_score'],
            'total_score' => $scores['total_score'],
            'remarks' => $remarks !== '' ? $remarks : null,
        ];
    }

    /**
     * คะแนนตามจำนวนครั้ง / จำนวนฐาน × น้ำหนัก (รวมไม่เกิน 100).
     *
     * @return array{quality_score: float, delivery_score: float, price_score: float, total_score: float}
     */
    public function computeLineScores(int $deliveries, int $qualityPass, int $deliveryOntime, int $priceStable): array
    {
        if ($deliveries <= 0) {
            return [
                'quality_score' => 0.0,
                'delivery_score' => 0.0,
                'price_score' => 0.0,
                'total_score' => 0.0,
            ];
        }

        $qs = round(($qualityPass / $deliveries) * self::WEIGHT_QUALITY, 2);
        $ds = round(($deliveryOntime / $deliveries) * self::WEIGHT_DELIVERY, 2);
        $ps = round(($priceStable / $deliveries) * self::WEIGHT_PRICE, 2);
        $t = round(min(100.0, $qs + $ds + $ps), 2);

        return [
            'quality_score' => $qs,
            'delivery_score' => $ds,
            'price_score' => $ps,
            'total_score' => $t,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function makeValidator(array $data): ValidatorInstance
    {
        $validator = Validator::make($data, [
            'period_from' => 'required|date',
            'period_to' => 'required|date|after_or_equal:period_from',
            'report_year_label' => 'nullable|string|max:64',
            'lines' => 'required|array|min:1',
            'lines.*.company_name' => 'required|string|max:500',
            'lines.*.products_services' => 'nullable|string|max:8000',
            'lines.*.deliveries_count' => 'required|integer|min:0',
            'lines.*.quality_pass_count' => 'required|integer|min:0',
            'lines.*.delivery_ontime_count' => 'required|integer|min:0',
            'lines.*.price_stable_count' => 'required|integer|min:0',
            'lines.*.remarks' => 'nullable|string|max:5000',
            'lines.*.quality_score' => 'required|numeric',
            'lines.*.delivery_score' => 'required|numeric',
            'lines.*.price_score' => 'required|numeric',
            'lines.*.total_score' => 'required|numeric',
        ]);

        $validator->after(function (ValidatorInstance $v) use ($data): void {
            /** @var array<int, array<string, mixed>> $lines */
            $lines = $data['lines'] ?? [];
            foreach ($lines as $i => $line) {
                $d = (int) ($line['deliveries_count'] ?? 0);
                if ($d <= 0) {
                    continue;
                }
                $q = (int) ($line['quality_pass_count'] ?? 0);
                $on = (int) ($line['delivery_ontime_count'] ?? 0);
                $ps = (int) ($line['price_stable_count'] ?? 0);
                if ($q > $d || $on > $d || $ps > $d) {
                    $v->errors()->add('lines.'.$i, __('vendor_eval_line_counts_exceed_base'));
                }
            }
        });

        return $validator;
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function create(array $validated, int $parentId, int $userId): VendorEvaluationRecord
    {
        $lines = $validated['lines'];
        $header = Arr::except($validated, ['lines']);
        $header['report_year_label'] = isset($header['report_year_label']) && is_string($header['report_year_label'])
            ? strip_tags(trim($header['report_year_label'])) : null;
        if ($header['report_year_label'] === '') {
            $header['report_year_label'] = null;
        }

        $rec = new VendorEvaluationRecord();
        $rec->fill($header);
        $rec->document_no = VendorEvaluationRecord::generateDocumentNo($parentId);
        $rec->parent_id = $parentId;
        $rec->created_by = $userId;
        $rec->save();

        $this->syncLines($rec, $lines);

        return $rec->fresh(['lines']);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function update(VendorEvaluationRecord $rec, array $validated): VendorEvaluationRecord
    {
        $lines = $validated['lines'];
        $header = Arr::except($validated, ['lines']);
        $header['report_year_label'] = isset($header['report_year_label']) && is_string($header['report_year_label'])
            ? strip_tags(trim($header['report_year_label'])) : null;
        if ($header['report_year_label'] === '') {
            $header['report_year_label'] = null;
        }

        $rec->fill($header);
        $rec->save();

        $this->syncLines($rec, $lines);

        return $rec->fresh(['lines']);
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     */
    protected function syncLines(VendorEvaluationRecord $rec, array $lines): void
    {
        $rec->lines()->delete();
        foreach ($lines as $idx => $line) {
            $rec->lines()->create(array_merge($line, ['line_no' => $idx]));
        }
    }
}
