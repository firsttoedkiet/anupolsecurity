<?php

namespace App\Services;

/**
 * ภาษีหัก ณ ที่จ่าย (ยาม): 3% × รายได้รวมในสลิป (รวมค่าจ้าง, โอที, รายได้ที่กรอกในสลิป)
 * ปัดเป็นบาทเต็ม
 */
final class GuardPayrollWithholdingTaxService
{
    public function amount(float $totalIncomeBase, bool $deductWithholdingTax, ?float $rate = null): float
    {
        if (! $deductWithholdingTax) {
            return 0.0;
        }

        $base = max(0.0, $totalIncomeBase);

        return round($base * (($rate ?? Pnd3Service::WITHHOLDING_RATE) / 100), 0);
    }
}
