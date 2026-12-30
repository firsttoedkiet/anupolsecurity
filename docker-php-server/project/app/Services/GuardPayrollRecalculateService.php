<?php

namespace App\Services;

use App\Models\PayRoll;
use Carbon\Carbon;

/**
 * คำนวณเงินสุทธิและยอดสะสม (YTD) ใหม่หลัง attendance / สลิปเปลี่ยน
 */
final class GuardPayrollRecalculateService
{
    public function __construct(
        private GuardPayrollNetSalaryService $guardPayrollNetSalaryService,
        private GuardPayrollYtdAccumulatorService $guardPayrollYtdAccumulatorService,
        private StockRequisitionPayrollDeductionService $stockRequisitionPayrollDeductionService,
    ) {
    }

    /**
     * บันทึกฟิลด์สลิปที่เปลี่ยนแล้ว (ถ้ามี) จากนั้นคำนวณเงินสุทธิและ sync ยอดสะสมภาษี/รายได้
     */
    public function refreshNetSalaryAndYearToDate(PayRoll $payroll): PayRoll
    {
        if (($payroll->payroll_kind ?? 'guard') === 'user') {
            return $payroll;
        }

        if ($payroll->isDirty()) {
            $payroll->saveQuietly();
            $payroll = $payroll->fresh();
        }

        $payroll->salary = $this->guardPayrollNetSalaryService->recalculateNetSalary($payroll);
        $payroll->saveQuietly();
        $this->stockRequisitionPayrollDeductionService->markSchedulesDeductedForPayroll($payroll);

        $this->guardPayrollYtdAccumulatorService->syncYearToDateTotals(
            (int) $payroll->parent_id,
            (int) $payroll->guard_id,
            (int) Carbon::parse((string) $payroll->end_date)->year
        );

        return $payroll->fresh();
    }
}
