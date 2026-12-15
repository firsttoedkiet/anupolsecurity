<?php

namespace App\Exports;

use App\Models\ReserveMoney;
use App\Models\WithdrawMoney;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class WithdrawMoneyIndexSheetsExport implements WithMultipleSheets
{
    /**
     * @param array<string, Collection> $rowsByType
     * @param array<string, Collection> $reserveRowsByType
     */
    public function __construct(
        private array $rowsByType,
        private string $dateRangeLine,
        private array $reserveRowsByType = []
    ) {
    }

    public function sheets(): array
    {
        $headings = [
            __('วันที่เบิก'),
            __('พนักงาน'),
            __('ชื่อหน่วยงาน'),
            __('Bank Name'),
            __('Bank Account Number'),
            __('จำนวนเงิน'),
            __('สถานะ'),
            __('หมายเหตุ'),
        ];

        return [
            $this->makeSheet(
                WithdrawMoney::TYPE_CASH,
                $headings,
                $this->dateRangeLine
            ),
            $this->makeSheet(
                WithdrawMoney::TYPE_NORMAL,
                $headings,
                $this->dateRangeLine
            ),
            $this->makeSheet(
                WithdrawMoney::TYPE_NON_SECURITY_GUARD,
                $headings,
                $this->dateRangeLine
            ),
            $this->makeSheet(
                WithdrawMoney::TYPE_RENT_WITHDRAW,
                $headings,
                $this->dateRangeLine
            ),
            $this->makeSheet(
                WithdrawMoney::TYPE_MTS_SALARY,
                $headings,
                $this->dateRangeLine
            ),
            $this->makeSheet(
                WithdrawMoney::TYPE_FUEL_WITHDRAW,
                $headings,
                $this->dateRangeLine
            ),
            $this->makeReserveSheet(ReserveMoney::TYPE_GENERAL),
            $this->makeReserveSheet(ReserveMoney::TYPE_FUEL),
        ];
    }

    private function makeSheet(string $typeKey, array $headings, string $dateRangeLine): WithdrawMoneyTypedSheet
    {
        $typeLabel = $this->typeDisplayLabel($typeKey);

        return new WithdrawMoneyTypedSheet(
            $this->rowsByType[$typeKey] ?? collect(),
            $headings,
            $this->excelSheetTitle($typeLabel),
            __('รายการเบิกเงิน') . ' — ' . $typeLabel,
            $dateRangeLine
        );
    }

    private function makeReserveSheet(string $typeKey): WithdrawMoneyTypedSheet
    {
        $headings = \App\Services\ReserveMoneyService::indexExportHeadingsForType($typeKey);
        $typeLabel = __(ReserveMoney::$typeLabels[$typeKey] ?? $typeKey);

        return new WithdrawMoneyTypedSheet(
            $this->reserveRowsByType[$typeKey] ?? collect(),
            $headings,
            $this->excelSheetTitle($typeLabel),
            __('เบิกเงินสำรองจ่าย') . ' — ' . $typeLabel,
            $this->dateRangeLine
        );
    }

    private function typeDisplayLabel(string $typeKey): string
    {
        return match ($typeKey) {
            WithdrawMoney::TYPE_CASH => __('เบิกเงินสด'),
            WithdrawMoney::TYPE_NON_SECURITY_GUARD => __('เบิกเงิน ยกเว้น security guard'),
            WithdrawMoney::TYPE_RENT_WITHDRAW => __('เบิกค่าห้องเช่า'),
            WithdrawMoney::TYPE_MTS_SALARY => __('เงินเบิกเงินเดือน มทส.'),
            WithdrawMoney::TYPE_FUEL_WITHDRAW => __('เบิกค่าน้ำมัน'),
            default => __('เบิกเงิน'),
        };
    }

    private function excelSheetTitle(string $label): string
    {
        return mb_strlen($label) > 31 ? mb_substr($label, 0, 31) : $label;
    }
}
