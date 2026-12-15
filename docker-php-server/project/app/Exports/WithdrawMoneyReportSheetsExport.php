<?php

namespace App\Exports;

use App\Models\WithdrawMoney;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class WithdrawMoneyReportSheetsExport implements WithMultipleSheets
{
    /**
     * @param array<string, Collection> $rowsByType
     */
    public function __construct(
        private array $rowsByType,
        private string $dateRangeLine
    ) {
    }

    public function sheets(): array
    {
        $headings = [
            __('ลำดับ'),
            __('รหัสพนักงาน'),
            __('ชื่อ-สกุล'),
            __('หน่วยงาน'),
            __('วันที่เบิก'),
            __('จำนวนเงิน'),
            __('โอนเข้าบัญชี'),
            __('สถานะ'),
        ];

        return [
            $this->makeSheet(WithdrawMoney::TYPE_CASH, $headings, $this->dateRangeLine),
            $this->makeSheet(WithdrawMoney::TYPE_NORMAL, $headings, $this->dateRangeLine),
            $this->makeSheet(WithdrawMoney::TYPE_NON_SECURITY_GUARD, $headings, $this->dateRangeLine),
            $this->makeSheet(WithdrawMoney::TYPE_RENT_WITHDRAW, $headings, $this->dateRangeLine),
            $this->makeSheet(WithdrawMoney::TYPE_MTS_SALARY, $headings, $this->dateRangeLine),
            $this->makeSheet(WithdrawMoney::TYPE_FUEL_WITHDRAW, $headings, $this->dateRangeLine),
        ];
    }

    private function makeSheet(string $typeKey, array $headings, string $dateRangeLine): WithdrawMoneyTypedSheet
    {
        $typeLabel = $this->typeDisplayLabel($typeKey);
        $headerLine1 = $this->reportHeaderLine1($typeKey, $typeLabel);

        return new WithdrawMoneyTypedSheet(
            $this->rowsByType[$typeKey] ?? collect(),
            $headings,
            $this->excelSheetTitle($typeLabel),
            $headerLine1,
            $dateRangeLine
        );
    }

    private function reportHeaderLine1(string $typeKey, string $typeLabel): string
    {
        return match ($typeKey) {
            WithdrawMoney::TYPE_CASH => __('ใบสรุปรายการเบิกเงินสด'),
            WithdrawMoney::TYPE_NORMAL => __('ใบสรุปรายการเบิกเงิน'),
            default => __('ใบสรุปรายการเบิกเงิน') . ' — ' . $typeLabel,
        };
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
