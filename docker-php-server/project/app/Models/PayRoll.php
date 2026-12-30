<?php

namespace App\Models;

use App\Services\GuardPayrollBracketEarningsService;
use App\Services\GuardPayrollEarlyCheckoutFineService;
use App\Services\GuardPayrollLateFineService;
use App\Services\GuardPayrollSlipManualLinesService;
use App\Services\GuardPayrollWithholdingTaxService;
use App\Services\UserPayrollService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

use App\Models\Concerns\AuditableChanges;

class PayRoll extends Model
{
    use AuditableChanges;
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'payroll_id',
        'date_type',
        'salary_month',
        'start_date',
        'end_date',
        'payment_date',
        'guard_id',
        'payroll_kind',
        'salary',
        'parent_id',
        'status',
        'slip_work_unit',
        'slip_position_allowance',
        'slip_holiday_pay',
        'slip_welfare',
        'slip_bonus',
        'slip_night_shift_allowance',
        'slip_diligence_allowance',
        'slip_travel_allowance',
        'slip_extra_earnings',
        'slip_absence_deduction',
        'slip_late_fine_deduction',
        'slip_early_checkout_fine_deduction',
        'slip_housing_deduction',
        'slip_loan_deduction',
        'slip_extra_deductions',
        'slip_ytd_income',
        'slip_ytd_tax',
        'slip_ytd_social_security',
        'slip_ytd_provident_fund',
    ];

    protected $casts = [
        'salary' => 'decimal:2',
        'payment_date' => 'date',
        'slip_position_allowance' => 'decimal:2',
        'slip_holiday_pay' => 'decimal:2',
        'slip_welfare' => 'decimal:2',
        'slip_bonus' => 'decimal:2',
        'slip_night_shift_allowance' => 'decimal:2',
        'slip_diligence_allowance' => 'decimal:2',
        'slip_travel_allowance' => 'decimal:2',
        'slip_extra_earnings' => 'array',
        'slip_absence_deduction' => 'decimal:2',
        'slip_late_fine_deduction' => 'decimal:2',
        'slip_early_checkout_fine_deduction' => 'decimal:2',
        'slip_housing_deduction' => 'decimal:2',
        'slip_loan_deduction' => 'decimal:2',
        'slip_extra_deductions' => 'array',
        'slip_ytd_income' => 'decimal:2',
        'slip_ytd_tax' => 'decimal:2',
        'slip_ytd_social_security' => 'decimal:2',
        'slip_ytd_provident_fund' => 'decimal:2',
    ];

    public function UserData()
    {
        return $this->hasOne(User::class, 'id', 'guard_id');
    }

    public function SalaryData()
    {
        if (($this->payroll_kind ?? 'guard') === 'user') {
            return app(UserPayrollService::class)->salaryBreakdownForUserPayroll($this);
        }

        $rows = Attendance::query()
            ->where('guard_id', $this->guard_id)
            ->where('generate_payroll', $this->id)
            ->whereNotNull('end_time')
            ->whereBetween('date', [$this->start_date, $this->end_date])
            ->get();

        if ($rows->isEmpty()) {
            return [
                'total_salary' => priceFormat(0),
                'total_minutes' => 0,
                'PayPerDay' => priceFormat(0),
                'PayPerHour' => priceFormat(0),
                'OtPayPerDay' => priceFormat(0),
                'work_days_count' => 0,
                'time' => '00:00',
                'total_late_fine' => 0,
                'total_late_fine_formatted' => priceFormat(0),
                'total_early_checkout_fine' => 0,
                'total_early_checkout_fine_formatted' => priceFormat(0),
                'total_ot_minutes' => 0,
                'ot_time' => '0 hr 0 min',
                'ot_pay' => 0,
                'ot_pay_formatted' => priceFormat(0),
                'social_security' => 0,
                'social_security_formatted' => priceFormat(0),
                'withholding_tax' => 0,
                'withholding_tax_formatted' => priceFormat(0),
            ];
        }

        $guardModel = Guard::query()
            ->where('user_id', $this->guard_id)
            ->where('parent_id', $this->parent_id)
            ->first();

        $settings = GeneralSetting::getForParent($this->parent_id);
        $payPerDay = ($guardModel && (float) $guardModel->pay_per_hour > 0)
            ? (float) $guardModel->pay_per_hour
            : (float) ($settings['rate_hourly'] ?? 0) * GuardPayrollBracketEarningsService::MAX_REGULAR_HOURS_PER_DAY;
        $otPayPerDay = (float) (optional($guardModel)->ot_pay_per_day ?? 0);
        $rateOt = (float) ($settings['rate_ot'] ?? 0);

        $rates = app(\App\Services\HrPayrollPolicy::class)->rates((int) $this->parent_id, (string) $this->end_date);
        if ($rates && (float)optional($guardModel)->pay_per_hour <= 0) {
            $payPerDay = (float)($rates->daily_default ?? $payPerDay);
        }
        $rateOt = (float)($rates->ot_hour_default ?? $rateOt);
        $calc = app(GuardPayrollBracketEarningsService::class)->computeFromAttendanceRows(
            $rows,
            $payPerDay,
            $otPayPerDay,
            $rateOt,
            (string) $this->start_date,
            (string) $this->end_date,
            $rates?->social
        );

        $grossSalary = $calc['gross_salary'];
        $totalLateFine = app(GuardPayrollLateFineService::class)->resolveForPayroll($this);
        $totalEarlyCheckoutFine = app(GuardPayrollEarlyCheckoutFineService::class)->resolveForPayroll($this);
        $totalMinutes = $calc['total_regular_minutes'];
        $totalOtMinutes = $calc['total_ot_minutes'];
        $otPay = $calc['ot_pay'];

        $return['total_salary'] = priceFormat(number_format($grossSalary, 2));
        $return['total_minutes'] = $totalMinutes;
        $return['PayPerDay'] = priceFormat(number_format($payPerDay, 2));
        $return['PayPerHour'] = priceFormat(number_format($payPerDay, 2));
        $return['OtPayPerDay'] = priceFormat(number_format($calc['ot_pay_per_day'], 2));
        $return['work_days_count'] = (int) ($calc['work_days_count'] ?? 0);
        $return['time'] = MinuteToTime($totalMinutes);
        $return['total_late_fine'] = $totalLateFine;
        $return['total_late_fine_formatted'] = priceFormat(number_format($totalLateFine, 2));
        $return['total_early_checkout_fine'] = $totalEarlyCheckoutFine;
        $return['total_early_checkout_fine_formatted'] = priceFormat(number_format($totalEarlyCheckoutFine, 2));
        $return['total_ot_minutes'] = $totalOtMinutes;
        $return['ot_time'] = MinuteToTime($totalOtMinutes);
        $return['ot_pay'] = $otPay;
        $return['ot_pay_formatted'] = priceFormat(number_format($otPay, 2));
        $deductWithholdingTax = (bool) optional($guardModel)->deduct_withholding_tax;
        $deductSocialSecurity = (bool) optional($guardModel)->deduct_social_security;
        $socialAmt = $deductSocialSecurity ? (float) ($calc['social_security_employee'] ?? 0) : 0.0;
        $manualEarnings = app(GuardPayrollSlipManualLinesService::class)->totalManualEarnings($this);
        $whtAmt = app(GuardPayrollWithholdingTaxService::class)->amount(
            $grossSalary + $otPay + $manualEarnings,
            $deductWithholdingTax,
            $rates?->tax
        );

        $return['social_security'] = $socialAmt;
        $return['social_security_formatted'] = priceFormat(number_format($socialAmt, 2));
        $return['withholding_tax'] = $whtAmt;
        $return['withholding_tax_formatted'] = priceFormat(number_format($whtAmt, 2));

        return $return;
    }

    /**
     * รายการเบิกเงินที่อนุมัติแล้วในช่วงเงินเดือน (สำหรับหักจากเงินเดือน)
     *
     * @return array{items: \Illuminate\Support\Collection, total: float, total_formatted: string}
     */
    public function getWithdrawDeductions()
    {
        $items = WithdrawMoney::where('guard_id', $this->guard_id)
            ->whereBetween('withdraw_date', [$this->start_date, $this->end_date])
            ->where('status', 'Approved')
            ->whereNotIn('withdrawal_type', WithdrawMoney::TYPES_EXCLUDED_FROM_PAYROLL_DEDUCTION)
            ->orderBy('withdraw_date')
            ->get();

        $total = (float) $items->sum('amount');

        return [
            'items' => $items,
            'total' => $total,
            'total_formatted' => priceFormat(number_format($total, 2)),
        ];
    }

    /**
     * รายการรับสภาพหนี้ที่ต้องหักในช่วงเงินเดือน (เฉพาะเอกสารที่แนบไฟล์เซ็นแล้ว)
     *
     * @return array{items: \Illuminate\Support\Collection, total: float, total_formatted: string}
     */
    public function getAcceptTheDebtDeductions()
    {
        $installments = AcceptTheDebtInstallment::whereHas('acceptTheDebt', function ($q) {
            $q->where('guard_id', $this->guard_id)
                ->where('parent_id', $this->parent_id)
                ->where('status', AcceptTheDebt::STATUS_COMPLETED);
        })
            ->whereBetween('installment_date', [$this->start_date, $this->end_date])
            ->with('acceptTheDebt')
            ->orderBy('installment_date')
            ->get();

        $total = (float) $installments->sum('amount');

        return [
            'items' => $installments,
            'total' => $total,
            'total_formatted' => priceFormat(number_format($total, 2)),
        ];
    }

    /**
     * รายการใบเบิกพัสดุที่จ่ายแล้วในช่วงเงินเดือน (สำหรับหักจากเงินเดือน)
     *
     * @return array{items: \Illuminate\Support\Collection, total: float, total_formatted: string}
     */
    public function getStockRequisitionDeductions()
    {
        $svc = app(\App\Services\StockRequisitionPayrollDeductionService::class);
        $data = $svc->deductionsForUserInPeriod(
            (int) $this->guard_id,
            (int) $this->parent_id,
            (string) $this->start_date,
            (string) $this->end_date,
            $this->id ? (int) $this->id : null
        );

        return [
            'items' => $data['items'],
            'total' => $data['total'],
            'total_formatted' => priceFormat(number_format($data['total'], 2)),
        ];
    }
}
