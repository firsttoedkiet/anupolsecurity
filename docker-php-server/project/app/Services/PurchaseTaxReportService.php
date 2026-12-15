<?php

namespace App\Services;

use App\Models\GoodsReceipt;
use App\Models\PurchaseTaxReport;
use App\Models\PurchaseTaxReportLine;
use App\Repositories\PurchaseTaxReportRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class PurchaseTaxReportService
{
    public function __construct(
        protected PurchaseTaxReportRepository $repository,
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function blankLinesTemplate(int $count = 15): array
    {
        $row = [
            'receipt_no' => '',
            'supplier_tax_id' => '',
            'supplier_name' => '',
            'document_date' => null,
            'amount_ex_vat' => '',
            'vat_amount' => '',
            'penalty' => '',
            'wht_pnd53' => '',
        ];

        return array_fill(0, max(1, $count), $row);
    }

    public function createForParent(int $parentId, array $input): PurchaseTaxReport
    {
        [$header, $lines] = $this->validateHeaderAndLines($parentId, $input, null);

        return DB::transaction(function () use ($parentId, $header, $lines) {
            $report = $this->repository->create(array_merge($header, ['parent_id' => $parentId]));
            $this->syncLines($report, $lines);

            return $report->fresh(['lines']);
        });
    }

    public function updateReport(PurchaseTaxReport $report, int $parentId, array $input): PurchaseTaxReport
    {
        if ((int) $report->parent_id !== $parentId) {
            abort(404);
        }

        [$header, $lines] = $this->validateHeaderAndLines($parentId, $input, $report->id);

        return DB::transaction(function () use ($report, $header, $lines) {
            $this->repository->update($report, $header);
            $report->refresh();
            $this->syncLines($report, $lines);

            return $report->fresh(['lines']);
        });
    }

    /**
     * Replace lines from goods receipts (ใบรับสินค้า) received in the report period.
     */
    public function importLinesFromGoodsReceipts(PurchaseTaxReport $report, int $parentId): int
    {
        if ((int) $report->parent_id !== $parentId) {
            abort(404);
        }

        $vatRate = (float) config('vat.rate', 0.07);
        $whtRate = (float) config('purchase_tax.wht_rate', 0.03);

        $grs = GoodsReceipt::query()
            ->with(['items', 'purchaseOrder'])
            ->where('parent_id', $parentId)
            ->where('status', 'received')
            ->whereYear('receipt_date', $report->report_year)
            ->whereMonth('receipt_date', $report->report_month)
            ->orderBy('receipt_date')
            ->orderBy('id')
            ->get();

        return DB::transaction(function () use ($report, $grs, $vatRate, $whtRate) {
            $report->lines()->delete();
            $sort = 0;
            foreach ($grs as $gr) {
                $base = round((float) $gr->items->sum(static fn ($i) => (float) $i->received_quantity * (float) $i->unit_price), 2);
                $vatApplicable = $gr->purchaseOrder?->is_vat_applicable ?? false;
                $vat = $vatApplicable ? round($base * $vatRate, 2) : 0.0;
                $penalty = 0.0;
                $wht = round($base * $whtRate, 2);
                $totals = PurchaseTaxReportLine::computeTotals([
                    'amount_ex_vat' => $base,
                    'vat_amount' => $vat,
                    'penalty' => $penalty,
                    'wht_pnd53' => $wht,
                ]);
                $supplierName = $gr->purchaseOrder?->to;
                if (($supplierName === null || trim((string) $supplierName) === '') && $gr->notes) {
                    $supplierName = trim(strip_tags((string) $gr->notes));
                    $supplierName = \Illuminate\Support\Str::limit($supplierName, 500);
                }

                PurchaseTaxReportLine::query()->create([
                    'purchase_tax_report_id' => $report->id,
                    'sort_order' => $sort++,
                    'goods_receipt_id' => $gr->id,
                    'receipt_no' => $gr->reference_no,
                    'supplier_tax_id' => $gr->purchaseOrder?->supplier_tax_id,
                    'supplier_name' => $supplierName ?: null,
                    'document_date' => $gr->receipt_date,
                    'amount_ex_vat' => $base,
                    'vat_amount' => $vat,
                    'penalty' => $penalty,
                    'total_gross' => $totals['total_gross'],
                    'wht_pnd53' => $wht,
                    'net_amount' => $totals['net_amount'],
                ]);
            }

            return $sort;
        });
    }

    /**
     * @return array{0: array<string, mixed>, 1: list<array<string, mixed>>}
     */
    protected function validateHeaderAndLines(int $parentId, array $input, ?int $reportId): array
    {
        $validator = Validator::make($input, [
            'report_year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'report_month' => ['required', 'integer', 'min:1', 'max:12'],
            'notes' => ['nullable', 'string', 'max:15000'],
            'lines' => ['nullable', 'array'],
            'lines.*.receipt_no' => ['nullable', 'string', 'max:100'],
            'lines.*.supplier_tax_id' => ['nullable', 'string', 'max:32'],
            'lines.*.supplier_name' => ['nullable', 'string', 'max:500'],
            'lines.*.document_date' => ['nullable', 'date'],
            'lines.*.amount_ex_vat' => ['nullable', 'numeric'],
            'lines.*.vat_amount' => ['nullable', 'numeric'],
            'lines.*.penalty' => ['nullable', 'numeric'],
            'lines.*.wht_pnd53' => ['nullable', 'numeric'],
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $yr = (int) ($input['report_year'] ?? 0);
        $mo = (int) ($input['report_month'] ?? 0);
        if ($this->repository->existsPeriod($parentId, $yr, $mo, $reportId)) {
            throw ValidationException::withMessages([
                'report_month' => __('purchase_tax duplicate period'),
            ]);
        }

        $v = $validator->validated();

        $header = [
            'report_year' => (int) $v['report_year'],
            'report_month' => (int) $v['report_month'],
            'notes' => $this->nullableMultiline($v['notes'] ?? null),
        ];

        $lines = $this->normalizeLines($v['lines'] ?? []);

        return [$header, $lines];
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    protected function normalizeLines(array $rows): array
    {
        $out = [];
        foreach ($rows as $row) {
            $receiptNo = $this->sanitizeLine((string) ($row['receipt_no'] ?? ''));
            $taxId = $this->sanitizeLine((string) ($row['supplier_tax_id'] ?? ''));
            $name = $this->sanitizeLine((string) ($row['supplier_name'] ?? ''));
            $docDate = $row['document_date'] ?? null;

            $amountEx = $this->nullableMoney($row['amount_ex_vat'] ?? null);
            $vat = $this->nullableMoney($row['vat_amount'] ?? null);
            $penalty = $this->nullableMoney($row['penalty'] ?? null);
            $wht = $this->nullableMoney($row['wht_pnd53'] ?? null);

            if (
                $receiptNo === '' && $taxId === '' && $name === ''
                && empty($docDate)
                && $amountEx === null && $vat === null && $penalty === null && $wht === null
            ) {
                continue;
            }

            $penaltyVal = $penalty ?? 0.0;
            $amountVal = $amountEx ?? 0.0;
            $vatVal = $vat ?? 0.0;
            $whtVal = $wht ?? 0.0;

            $totals = PurchaseTaxReportLine::computeTotals([
                'amount_ex_vat' => $amountVal,
                'vat_amount' => $vatVal,
                'penalty' => $penaltyVal,
                'wht_pnd53' => $whtVal,
            ]);

            $out[] = [
                'goods_receipt_id' => null,
                'receipt_no' => $receiptNo !== '' ? $receiptNo : null,
                'supplier_tax_id' => $taxId !== '' ? $taxId : null,
                'supplier_name' => $name !== '' ? $name : null,
                'document_date' => $docDate ?: null,
                'amount_ex_vat' => $amountVal,
                'vat_amount' => $vatVal,
                'penalty' => $penaltyVal,
                'total_gross' => $totals['total_gross'],
                'wht_pnd53' => $whtVal,
                'net_amount' => $totals['net_amount'],
            ];
        }

        return $out;
    }

    /**
     * @param list<array<string, mixed>> $lines
     */
    protected function syncLines(PurchaseTaxReport $report, array $lines): void
    {
        $report->lines()->delete();
        foreach ($lines as $i => $line) {
            PurchaseTaxReportLine::query()->create(array_merge($line, [
                'purchase_tax_report_id' => $report->id,
                'sort_order' => $i,
            ]));
        }
    }

    protected function nullableMoney(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        return round((float) $value, 2);
    }

    protected function sanitizeLine(?string $value): string
    {
        if ($value === null) {
            return '';
        }

        return trim(preg_replace('/\s+/u', ' ', strip_tags($value)) ?? '');
    }

    protected function nullableMultiline(?string $value): ?string
    {
        if ($value === null || trim(strip_tags($value)) === '') {
            return null;
        }

        return trim(strip_tags($value));
    }
}
