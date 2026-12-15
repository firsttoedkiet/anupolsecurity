<?php

namespace Tests\Unit;

use App\Models\Attendance;
use App\Services\GuardPayrollBracketEarningsService;
use App\Services\GuardPayrollWithholdingTaxService;
use Illuminate\Support\Collection;
use Tests\TestCase;

class GuardPayrollEarningsTest extends TestCase
{
    public function test_period_flat_daily_pay_uses_actual_check_in_days_not_calendar_days(): void
    {
        $rows = new Collection([
            $this->attendanceRow('2026-05-02'),
            $this->attendanceRow('2026-05-03'),
        ]);

        $calc = app(GuardPayrollBracketEarningsService::class)->computeFromAttendanceRows(
            $rows,
            400.0,
            120.0,
            90.0,
            '2026-05-01',
            '2026-05-15'
        );

        $this->assertSame(800.0, $calc['gross_salary']);
        $this->assertSame(240.0, $calc['ot_pay']);
        $this->assertSame(2, $calc['work_days_count']);
    }

    public function test_withholding_tax_uses_total_income_and_rounds_to_whole_baht(): void
    {
        $wht = app(GuardPayrollWithholdingTaxService::class)->amount(6000.0 + 1800.0 + 520.0, true);

        $this->assertSame(250.0, $wht);
    }

    public function test_social_security_capped_at_thirteen_work_days(): void
    {
        $rows = new Collection();
        for ($day = 1; $day <= 14; $day++) {
            $rows->push($this->attendanceRow(sprintf('2026-05-%02d', $day)));
        }

        $calc = app(GuardPayrollBracketEarningsService::class)->computeFromAttendanceRows(
            $rows,
            400.0,
            120.0,
            90.0,
            '2026-05-01',
            '2026-05-15'
        );

        $this->assertSame(14, $calc['work_days_count']);
        $this->assertSame(260.0, $calc['social_security_employee']);
    }

    public function test_social_security_for_26_to_25_period_is_capped_at_twenty_six_days(): void
    {
        $rows = new Collection();
        for ($day = 26; $day <= 31; $day++) {
            $rows->push($this->attendanceRow(sprintf('2026-05-%02d', $day)));
        }
        for ($day = 1; $day <= 25; $day++) {
            $rows->push($this->attendanceRow(sprintf('2026-06-%02d', $day)));
        }

        $calc = app(GuardPayrollBracketEarningsService::class)->computeFromAttendanceRows(
            $rows,
            400.0,
            120.0,
            90.0,
            '2026-05-26',
            '2026-06-25'
        );

        $this->assertSame(31, $calc['work_days_count']);
        $this->assertSame(520.0, $calc['social_security_employee']);
    }

    private function attendanceRow(string $date): Attendance
    {
        $row = new Attendance;
        $row->date = $date;
        $row->start_time = '19:00:00';
        $row->end_time = '07:00:00';
        $row->late_fine = 0;

        return $row;
    }
}
