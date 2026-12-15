<?php

namespace App\Exports;

use App\Models\ReserveMoney;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class ReserveMoneyIndexSheetsExport implements WithMultipleSheets
{
    /**
     * @param array<string, \Illuminate\Support\Collection> $rowsByType
     */
    public function __construct(
        private array $rowsByType,
        private string $dateRangeLine
    ) {
    }

    public function sheets(): array
    {
        return [
            $this->makeSheet(ReserveMoney::TYPE_GENERAL),
            $this->makeSheet(ReserveMoney::TYPE_FUEL),
        ];
    }

    private function makeSheet(string $typeKey): WithdrawMoneyTypedSheet
    {
        $headings = \App\Services\ReserveMoneyService::indexExportHeadingsForType($typeKey);
        $typeLabel = __(ReserveMoney::$typeLabels[$typeKey] ?? $typeKey);

        return new WithdrawMoneyTypedSheet(
            $this->rowsByType[$typeKey] ?? collect(),
            $headings,
            $this->excelSheetTitle($typeLabel),
            __('เบิกเงินสำรองจ่าย') . ' — ' . $typeLabel,
            $this->dateRangeLine
        );
    }

    private function excelSheetTitle(string $label): string
    {
        return mb_strlen($label) > 31 ? mb_substr($label, 0, 31) : $label;
    }
}
