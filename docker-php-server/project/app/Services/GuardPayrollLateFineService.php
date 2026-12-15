<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\PayRoll;

/**
 * ค่าปรับมาสายบนสลิป: ดึงจาก attendance หรือใช้ค่าที่กรอกทับบน payroll
 */
final class GuardPayrollLateFineService
{
    public function __construct(
        private AttendanceFineService $attendanceFineService,
    ) {
    }

    public function totalFromAttendance(PayRoll $payroll): float
    {
        if (($payroll->payroll_kind ?? 'guard') === 'user') {
            return 0.0;
        }

        return $this->attendanceFineService->totalsForPayroll($payroll)['late_fine'];
    }

    public function resolveForPayroll(PayRoll $payroll, ?float $fromAttendanceCalc = null): float
    {
        if ($payroll->slip_late_fine_deduction !== null && $payroll->slip_late_fine_deduction !== '') {
            return round(max(0, (float) $payroll->slip_late_fine_deduction), 2);
        }

        if ($fromAttendanceCalc !== null) {
            return round(max(0, $fromAttendanceCalc), 2);
        }

        return $this->totalFromAttendance($payroll);
    }
}
