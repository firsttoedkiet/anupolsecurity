<?php

namespace App\Services;

use App\Models\AcceptTheDebt;
use App\Models\AcceptTheDebtInstallment;
use App\Models\GeneralSetting;
use App\Models\Notification;
use App\Models\PatrolWorkVisit;
use App\Models\PayRoll;
use App\Models\User;
use App\Models\UserTimeAttendance;
use App\Models\WithdrawMoney;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class UserPayrollService
{
    public function __construct(
        private StockRequisitionPayrollDeductionService $stockRequisitionPayrollDeductionService,
        private PayRollService $payRollService,
        private GuardPayrollSlipManualLinesService $slipManualLinesService,
        private HolidayPaySuggestion $holidayPaySuggestion,
    ) {
    }

    private const STAFF_TYPES_EXCLUDED = ['client', 'security guard', 'tenant', 'maintainer'];

    /** หักพักเที่ยงต่อวันที่มีรายการลงเวลา (นาที) */
    private const LUNCH_BREAK_MINUTES_PER_DAY = 60;

    /**
     * @return Collection<int, string>
     */
    public function staffUsersForSelect(int $parentId): Collection
    {
        $users = User::query()
            ->where('parent_id', $parentId)
            ->whereNotIn('type', self::STAFF_TYPES_EXCLUDED)
            ->orderBy('name')
            ->pluck('name', 'id');

        return $users->prepend(__('Select User'), '');
    }

    /**
     * @param  array{user_id?: int, status?: string, date_from?: string, date_to?: string}  $filters
     * @return \Illuminate\Database\Eloquent\Collection<int, PayRoll>
     */
    public function payRollsForParent(int $parentId, array $filters = []): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $query = PayRoll::query()
            ->with('UserData')
            ->where('parent_id', $parentId)
            ->where('payroll_kind', 'user');

        $this->payRollService->applyUserPayrollIndexFilters($query, $filters);

        return $query->orderByDesc('id')->paginate(datatableListPerPage())->withQueryString();
    }

    public function assertStaffUser(int $parentId, int $userId): void
    {
        $exists = User::query()
            ->where('id', $userId)
            ->where('parent_id', $parentId)
            ->whereNotIn('type', self::STAFF_TYPES_EXCLUDED)
            ->exists();

        if (!$exists) {
            throw ValidationException::withMessages([
                'user_id' => [__('Invalid user.')],
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{created: int, notification_error: string}
     *
     * @throws ValidationException
     */
    public function generatePayrolls(array $input, int $parentId): array
    {
        $isIndividual = ($input['generate_mode'] ?? '') === 'individual';
        $rules = [
            'payroll_type' => 'required|in:monthly,manually',
            'salary_month' => 'nullable|string',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
        ];
        if ($isIndividual) {
            $rules['user_id'] = 'required|integer|exists:users,id';
        }
        $validator = Validator::make($input, $rules);
        $validator->validate();

        $startDate = Carbon::parse((string) $input['start_date'])->format('Y-m-d');
        $endDate = Carbon::parse((string) $input['end_date'])->format('Y-m-d');
        $payrollType = (string) $input['payroll_type'];
        $salaryMonth = $input['salary_month'] ?? null;

        if ($isIndividual) {
            $this->assertStaffUser($parentId, (int) $input['user_id']);
        }

        $staffUserIds = User::query()
            ->where('parent_id', $parentId)
            ->whereNotIn('type', self::STAFF_TYPES_EXCLUDED)
            ->pluck('id')
            ->all();

        $duplicatePayrollsQuery = PayRoll::query()
            ->where('parent_id', $parentId)
            ->where('payroll_kind', 'user')
            ->whereDate('start_date', $startDate)
            ->whereDate('end_date', $endDate)
            ->where('status', 'Unpaid');

        if ($isIndividual) {
            $duplicatePayrollsQuery->where('guard_id', (int) $input['user_id']);
        } else {
            $duplicatePayrollsQuery->whereIn('guard_id', $staffUserIds);
        }

        $duplicatePayrolls = $duplicatePayrollsQuery->orderBy('id')->get();
        $canonicalPayrollByUser = $duplicatePayrolls
            ->groupBy(fn ($p) => (int) $p->guard_id)
            ->map(fn ($group) => $group->first());
        $existingPayrollIds = $duplicatePayrolls->pluck('id')->unique()->values()->all();

        $utaByUser = UserTimeAttendance::query()
            ->where('parent_id', $parentId)
            ->whereNotNull('time_end')
            ->where(function ($q) use ($existingPayrollIds) {
                $q->where('generate_payroll', 0);
                if ($existingPayrollIds !== []) {
                    $q->orWhereIn('generate_payroll', $existingPayrollIds);
                }
            })
            ->whereBetween('attendance_date', [$startDate, $endDate])
            ->when($isIndividual, fn ($q) => $q->where('user_id', (int) $input['user_id']))
            ->when(! $isIndividual, fn ($q) => $q->whereIn('user_id', $staffUserIds))
            ->select('user_id')
            ->selectRaw('SUM(
                TIMESTAMPDIFF(MINUTE,
                    CONCAT(attendance_date, " ", time_start),
                    IF(time_end <= time_start,
                        CONCAT(DATE_ADD(attendance_date, INTERVAL 1 DAY), " ", time_end),
                        CONCAT(attendance_date, " ", time_end)
                    )
                )
            ) as total_raw_minutes')
            ->selectRaw('COUNT(*) as day_count')
            ->groupBy('user_id')
            ->get()
            ->keyBy('user_id');

        $patrolByUser = DB::table('patrol_work_visits')
            ->where('parent_id', $parentId)
            ->whereNotNull('check_out_at')
            ->where(function ($q) use ($existingPayrollIds) {
                $q->where('generate_payroll', 0);
                if ($existingPayrollIds !== []) {
                    $q->orWhereIn('generate_payroll', $existingPayrollIds);
                }
            })
            ->whereDate('check_in_at', '>=', $startDate)
            ->whereDate('check_in_at', '<=', $endDate)
            ->when($isIndividual, fn ($q) => $q->where('user_id', (int) $input['user_id']))
            ->when(! $isIndividual, fn ($q) => $q->whereIn('user_id', $staffUserIds))
            ->groupBy('user_id')
            ->select('user_id')
            ->selectRaw('COALESCE(SUM(TIMESTAMPDIFF(MINUTE, check_in_at, check_out_at)), 0) as patrol_minutes')
            ->selectRaw('COUNT(*) as patrol_row_count')
            ->get()
            ->keyBy('user_id');

        $allUserIds = collect($utaByUser->keys())
            ->merge($patrolByUser->keys())
            ->unique()
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        $userIdsForOt = $allUserIds;
        $otByUser = $this->sumOtMinutesByUser($parentId, $userIdsForOt, $startDate, $endDate, 0, $existingPayrollIds);

        $notificationError = '';
        $settings = GeneralSetting::getForParent($parentId);
        $lunchBreakMinutes = self::LUNCH_BREAK_MINUTES_PER_DAY;
        $rateOt = (float) ($settings['rate_ot'] ?? 0);
        $created = 0;

        foreach ($allUserIds as $userId) {
            $utaRow = $utaByUser->get($userId);
            $patrolRow = $patrolByUser->get($userId);
            $utaMinutes = (float) (optional($utaRow)->total_raw_minutes ?? 0);
            $utaRowCount = (int) (optional($utaRow)->day_count ?? 0);
            $patrolMinutes = (float) (optional($patrolRow)->patrol_minutes ?? 0);
            $patrolRowCount = (int) (optional($patrolRow)->patrol_row_count ?? 0);
            $totalRawMinutes = $utaMinutes + $patrolMinutes;
            $dayCount = $utaRowCount + $patrolRowCount;
            if ($totalRawMinutes <= 0) {
                continue;
            }
            $payPerHour = (float) ($settings['rate_hourly'] ?? 0);
            $payPerMinute = $payPerHour / 60;
            $totalOtMinutes = (float) ($otByUser[$userId] ?? 0);
            $totalMinutes = max(0, $totalRawMinutes - ($dayCount * $lunchBreakMinutes) - $totalOtMinutes);
            $grossSalary = $payPerMinute * $totalMinutes;
            $otPay = $rateOt > 0 ? ($totalOtMinutes / 60) * $rateOt : 0;

            $totalWithdraw = (float) WithdrawMoney::where('guard_id', $userId)
                ->whereBetween('withdraw_date', [$startDate, $endDate])
                ->where('status', 'Approved')
                ->sum('amount');

            $totalAcceptTheDebt = (float) AcceptTheDebtInstallment::whereHas('acceptTheDebt', function ($q) use ($userId, $parentId) {
                $q->where('guard_id', $userId)
                    ->where('parent_id', $parentId)
                    ->where('status', AcceptTheDebt::STATUS_COMPLETED);
            })
                ->whereBetween('installment_date', [$startDate, $endDate])
                ->sum('amount');

            $totalStockRequisition = $this->stockRequisitionPayrollDeductionService->totalForUserInPeriod(
                $userId,
                $parentId,
                $startDate,
                $endDate,
                (int) ($canonicalPayrollByUser->get($userId)?->id ?? 0)
            );

            $taxableBase = max(0, $grossSalary + $otPay);
            $staffUserRow = User::query()->find($userId);
            $deductWithholdingTax = (bool) optional($staffUserRow)->deduct_withholding_tax;
            $deductSocialSecurity = (bool) optional($staffUserRow)->deduct_social_security;

            $withheldTax = $deductWithholdingTax
                ? round($taxableBase * (Pnd3Service::WITHHOLDING_RATE / 100), 2)
                : 0;

            $socialSecurity = 0;
            if ($deductSocialSecurity) {
                $socialSecurityBase = max(0, $grossSalary);
                if ($socialSecurityBase <= 1650) {
                    $socialSecurity = 83;
                } elseif ($socialSecurityBase >= 17500) {
                    $socialSecurity = 875;
                } else {
                    $socialSecurity = round($socialSecurityBase * 0.05, 2);
                }
            }

            $netSalary = max(
                0,
                $grossSalary + $otPay - $totalWithdraw - $totalAcceptTheDebt - $totalStockRequisition - $withheldTax - $socialSecurity
            );

            $existingForUser = $canonicalPayrollByUser->get($userId);
            $isNewPayroll = $existingForUser === null;
            if ($isNewPayroll) {
                $payRoll = new PayRoll();
                $payRoll->payroll_id = $this->nextPayrollDisplayId($parentId);
                $payRoll->payroll_kind = 'user';
                $payRoll->parent_id = $parentId;
                $payRoll->status = 'Unpaid';
            } else {
                $payRoll = $existingForUser;
            }
            $payRoll->date_type = $payrollType;
            $payRoll->salary_month = $salaryMonth;
            $payRoll->start_date = $startDate;
            $payRoll->end_date = $endDate;
            $payRoll->guard_id = $userId;
            $payRoll->salary = (string) round($netSalary, 2);
            $payRoll->save();

            UserTimeAttendance::query()
                ->where('parent_id', $parentId)
                ->where('user_id', $userId)
                ->whereBetween('attendance_date', [$startDate, $endDate])
                ->whereNotNull('time_end')
                ->update(['generate_payroll' => $payRoll->id]);

            PatrolWorkVisit::query()
                ->where('parent_id', $parentId)
                ->where('user_id', $userId)
                ->whereDate('check_in_at', '>=', $startDate)
                ->whereDate('check_in_at', '<=', $endDate)
                ->whereNotNull('check_out_at')
                ->update(['generate_payroll' => $payRoll->id]);

            // TOR SYS-05.7: เติมค่าแนะนำค่าจ้างวันหยุดเฉพาะสลิปที่สร้างใหม่ (ช่องยังว่าง/0)
            // ทำหลังผูกแถวลงเวลาแล้ว เพื่อให้ SalaryData() คิดฐานค่าจ้างได้ครบ
            if ($isNewPayroll && $this->holidayPaySuggestion->applyIfEmpty($payRoll) !== null) {
                $payRoll->salary = $this->recalculateNetSalary($payRoll);
                $payRoll->saveQuietly();
            }
            $this->stockRequisitionPayrollDeductionService->markSchedulesDeductedForPayroll($payRoll);

            PayRoll::query()
                ->where('parent_id', $parentId)
                ->where('payroll_kind', 'user')
                ->where('guard_id', $userId)
                ->whereDate('start_date', $startDate)
                ->whereDate('end_date', $endDate)
                ->where('status', 'Unpaid')
                ->where('id', '!=', $payRoll->id)
                ->delete();

            $created++;

            if ($isNewPayroll) {
                $module = 'payslip_create';
                $notification = Notification::where('parent_id', $parentId)->where('module', $module)->first();
                $setting = settings();
                if (! empty($notification)) {
                    $notificationResponse = MessageReplace($notification, $payRoll->id);
                    $datas = [
                        'subject' => $notificationResponse['subject'],
                        'message' => $notificationResponse['message'],
                        'module' => $module,
                        'logo' => $setting['company_logo'],
                    ];

                    if ($notification->enabled_email == 1) {
                        $to = optional($payRoll->UserData)->email;
                        $response = commonEmailSend($to, $datas);
                        if ($response['status'] == 'error') {
                            $notificationError = $response['message'];
                        }
                    }
                    if ($notification->enabled_sms == 1 && ! empty(optional($payRoll->UserData)->phone_number)) {
                        $twilioSid = getSettingsValByName('twilio_sid');
                        if (! empty($twilioSid)) {
                            send_twilio_msg(optional($payRoll->UserData)->phone_number, $notificationResponse['sms_message']);
                        }
                    }
                }
            }
        }

        return [
            'created' => $created,
            'notification_error' => $notificationError,
        ];
    }

    /**
     * รายละเอียดค่าจ้างจาก user_time_attendances + patrol_work_visits สำหรับสลิป
     *
     * @return array<string, mixed>
     */
    public function salaryBreakdownForUserPayroll(PayRoll $payroll): array
    {
        if (($payroll->payroll_kind ?? 'guard') !== 'user') {
            return [];
        }

        $emptyBreakdown = [
            'total_salary' => priceFormat(0),
            'total_minutes' => 0,
            'PayPerHour' => priceFormat(0),
            'time' => '00:00',
            'total_raw_minutes' => 0,
            'raw_time' => '00:00',
            'attendance_raw_minutes' => 0,
            'attendance_time' => '00:00',
            'patrol_raw_minutes' => 0,
            'patrol_time' => '00:00',
            'patrol_rows' => 0,
            'lunch_break_days' => 0,
            'lunch_break_minutes_per_day' => self::LUNCH_BREAK_MINUTES_PER_DAY,
            'lunch_break_deduct_minutes' => 0,
            'lunch_break_time' => '00:00',
            'total_late_fine' => 0,
            'total_late_fine_formatted' => priceFormat(0),
            'total_ot_minutes' => 0,
            'ot_time' => '0 hr 0 min',
            'ot_pay' => 0,
            'ot_pay_formatted' => priceFormat(0),
        ];

        $attendance = UserTimeAttendance::query()
            ->where('parent_id', $payroll->parent_id)
            ->where('user_id', $payroll->guard_id)
            ->where('generate_payroll', $payroll->id)
            ->whereNotNull('time_end')
            ->select('user_id')
            ->selectRaw('SUM(
                TIMESTAMPDIFF(MINUTE,
                    CONCAT(attendance_date, " ", time_start),
                    IF(time_end <= time_start,
                        CONCAT(DATE_ADD(attendance_date, INTERVAL 1 DAY), " ", time_end),
                        CONCAT(attendance_date, " ", time_end)
                    )
                )
            ) as total_raw_minutes')
            ->selectRaw('COUNT(*) as day_count')
            ->groupBy('user_id')
            ->first();

        $patrolStats = DB::table('patrol_work_visits')
            ->where('parent_id', $payroll->parent_id)
            ->where('user_id', $payroll->guard_id)
            ->where('generate_payroll', $payroll->id)
            ->selectRaw('COALESCE(SUM(TIMESTAMPDIFF(MINUTE, check_in_at, check_out_at)), 0) as patrol_minutes')
            ->selectRaw('COUNT(*) as patrol_rows')
            ->first();

        $utaRaw = $attendance ? (float) ($attendance->total_raw_minutes ?? 0) : 0.0;
        $utaRows = $attendance ? (int) ($attendance->day_count ?? 0) : 0;
        $patrolMinutes = (float) ($patrolStats->patrol_minutes ?? 0);
        $patrolRows = (int) ($patrolStats->patrol_rows ?? 0);

        if ($utaRaw <= 0 && $patrolMinutes <= 0) {
            return $emptyBreakdown;
        }

        $settings = GeneralSetting::getForParent((int) $payroll->parent_id);
        $payPerHour = (float) ($settings['rate_hourly'] ?? 0);
        $payPerMinute = $payPerHour / 60;
        $lunchBreakMinutes = self::LUNCH_BREAK_MINUTES_PER_DAY;
        $rateOt = (float) ($settings['rate_ot'] ?? 0);
        $totalRawMinutes = $utaRaw + $patrolMinutes;
        $dayCount = $utaRows + $patrolRows;
        $lunchDeductMinutes = $dayCount * $lunchBreakMinutes;

        $otByUser = $this->sumOtMinutesByUser(
            (int) $payroll->parent_id,
            [(int) $payroll->guard_id],
            (string) $payroll->start_date,
            (string) $payroll->end_date,
            (int) $payroll->id
        );
        $totalOtMinutes = (float) ($otByUser[(int) $payroll->guard_id] ?? 0);

        $totalMinutes = max(0, $totalRawMinutes - $lunchDeductMinutes - $totalOtMinutes);
        $grossSalary = $payPerMinute * $totalMinutes;
        $totalLateFine = 0.0;
        $otPay = $rateOt > 0 ? ($totalOtMinutes / 60) * $rateOt : 0;

        return [
            'total_salary' => priceFormat(number_format($grossSalary, 2)),
            'total_minutes' => $totalMinutes,
            'PayPerHour' => priceFormat(number_format($payPerHour, 2)),
            'time' => MinuteToTime($totalMinutes),
            'total_raw_minutes' => (int) round($totalRawMinutes),
            'raw_time' => MinuteToTime((int) round($totalRawMinutes)),
            'attendance_raw_minutes' => (int) round($utaRaw),
            'attendance_time' => MinuteToTime((int) round($utaRaw)),
            'patrol_raw_minutes' => (int) round($patrolMinutes),
            'patrol_time' => MinuteToTime((int) round($patrolMinutes)),
            'patrol_rows' => $patrolRows,
            'lunch_break_days' => $dayCount,
            'lunch_break_minutes_per_day' => $lunchBreakMinutes,
            'lunch_break_deduct_minutes' => (int) round($lunchDeductMinutes),
            'lunch_break_time' => MinuteToTime((int) round($lunchDeductMinutes)),
            'total_late_fine' => $totalLateFine,
            'total_late_fine_formatted' => priceFormat(number_format($totalLateFine, 2)),
            'total_ot_minutes' => $totalOtMinutes,
            'ot_time' => MinuteToTime((int) round($totalOtMinutes)),
            'ot_pay' => $otPay,
            'ot_pay_formatted' => priceFormat(number_format($otPay, 2)),
        ];
    }

    /**
     * นาที OT รวมต่อ user: เวลาสิ้นสุดกะ (duty_working_times.to_time) เทียบกับเวลาเช็คเอาต์จริง (check_out_at)
     * ถ้าไม่มี check_out_at ใช้ time_end ตามกะในตารางลงเวลา (พฤติกรรมเดิม)
     *
     * @param  int  $generatePayroll  0 = ยังไม่สร้าง payroll, >0 = เฉพาะแถวที่ผูก payroll id นี้
     * @param  int[]  $orGeneratePayrollIds  รวมแถวที่ผูก payroll id เหล่านี้ (ใช้ตอน regenerate)
     * @return array<int, float> user_id => นาที OT
     */
    private function sumOtMinutesByUser(
        int $parentId,
        array $userIds,
        string $startDate,
        string $endDate,
        int $generatePayroll,
        array $orGeneratePayrollIds = []
    ): array {
        if ($userIds === []) {
            return [];
        }

        $dutyEndExpr = 'IF(duty_working_times.to_time < duty_working_times.from_time,
                    CONCAT(DATE_ADD(uta.attendance_date, INTERVAL 1 DAY), " ", COALESCE(IF(LENGTH(TRIM(duty_working_times.to_time))<=5, CONCAT(TRIM(duty_working_times.to_time), ":00"), TRIM(duty_working_times.to_time)), "00:00:00")),
                    CONCAT(uta.attendance_date, " ", COALESCE(IF(LENGTH(TRIM(duty_working_times.to_time))<=5, CONCAT(TRIM(duty_working_times.to_time), ":00"), TRIM(duty_working_times.to_time)), "00:00:00"))
                )';

        $scheduledEndExpr = 'IF(uta.time_end <= uta.time_start,
                    CONCAT(DATE_ADD(uta.attendance_date, INTERVAL 1 DAY), " ", uta.time_end),
                    CONCAT(uta.attendance_date, " ", uta.time_end)
                )';

        $rows = DB::table('user_time_attendances as uta')
            ->select('uta.user_id')
            ->selectRaw('COALESCE(SUM(GREATEST(0, TIMESTAMPDIFF(MINUTE,
                '.$dutyEndExpr.',
                COALESCE(uta.check_out_at, '.$scheduledEndExpr.')
            ))), 0) as total_ot_minutes')
            ->join('client_user_assignments as cua', function ($j) use ($parentId) {
                $j->on('cua.user_id', '=', 'uta.user_id')
                    ->where('cua.parent_id', '=', $parentId)
                    ->where('uta.parent_id', '=', $parentId)
                    ->whereColumn('cua.start_date', '<=', 'uta.attendance_date')
                    ->whereColumn('cua.end_date', '>=', 'uta.attendance_date')
                    ->whereRaw('cua.client_id <=> uta.client_id')
                    ->whereRaw('cua.location <=> uta.location')
                    ->where('cua.duty_time', '>', 0);
            })
            ->join('duty_working_times', function ($j) use ($parentId) {
                $j->on('duty_working_times.duty_time_id', '=', 'cua.duty_time')
                    ->whereRaw('duty_working_times.day = ELT(DAYOFWEEK(uta.attendance_date), "Sunday", "Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday")')
                    ->whereRaw('duty_working_times.from_time <= uta.time_start')
                    ->whereRaw('(duty_working_times.to_time >= uta.time_start OR duty_working_times.to_time < duty_working_times.from_time)')
                    ->where('duty_working_times.parent_id', '=', $parentId);
            })
            ->where('uta.parent_id', $parentId)
            ->whereNotNull('uta.time_end')
            ->where(function ($q) use ($generatePayroll, $orGeneratePayrollIds) {
                $q->where('uta.generate_payroll', $generatePayroll);
                if ($orGeneratePayrollIds !== []) {
                    $q->orWhereIn('uta.generate_payroll', $orGeneratePayrollIds);
                }
            })
            ->whereBetween('uta.attendance_date', [$startDate, $endDate])
            ->whereIn('uta.user_id', $userIds)
            ->groupBy('uta.user_id')
            ->get();

        $out = [];
        foreach ($rows as $r) {
            $out[(int) $r->user_id] = (float) ($r->total_ot_minutes ?? 0);
        }

        return $out;
    }

    private function nextPayrollDisplayId(int $parentId): int
    {
        $latest = PayRoll::query()->where('parent_id', $parentId)->latest('id')->first();

        return $latest ? ((int) $latest->payroll_id + 1) : 1;
    }

    /**
     * @return array<int, array{label: string, amount: float|string}>
     */
    public function slipExtraEarningsForEdit(PayRoll $payroll): array
    {
        $rows = $this->slipManualLinesService->extraEarningsFromModel($payroll);

        if ($rows === []) {
            return [['label' => '', 'amount' => '']];
        }

        return $rows;
    }

    /**
     * @return array<int, array{label: string, amount: float|string}>
     */
    public function slipExtraDeductionsForEdit(PayRoll $payroll): array
    {
        $rows = $this->slipManualLinesService->extraDeductionsFromModel($payroll);

        if ($rows === []) {
            return [['label' => '', 'amount' => '']];
        }

        return $rows;
    }

    /**
     * @return array<string, string>
     */
    public function slipUpdateValidationRules(): array
    {
        return [
            'slip_bonus' => 'nullable|numeric|min:0',
            'slip_position_allowance' => 'nullable|numeric|min:0',
            'slip_welfare' => 'nullable|numeric|min:0',
            'slip_holiday_pay' => 'nullable|numeric|min:0',
            'slip_travel_allowance' => 'nullable|numeric|min:0',
            'slip_night_shift_allowance' => 'nullable|numeric|min:0',
            'slip_diligence_allowance' => 'nullable|numeric|min:0',
            'slip_absence_deduction' => 'nullable|numeric|min:0',
            'slip_housing_deduction' => 'nullable|numeric|min:0',
            'slip_loan_deduction' => 'nullable|numeric|min:0',
            'slip_extra_earnings' => 'nullable|array',
            'slip_extra_earnings.*.label' => 'nullable|string|max:500',
            'slip_extra_earnings.*.amount' => 'nullable|numeric|min:0',
            'slip_extra_deductions' => 'nullable|array',
            'slip_extra_deductions.*.label' => 'nullable|string|max:500',
            'slip_extra_deductions.*.amount' => 'nullable|numeric|min:0',
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function applySlipFieldsFromRequest(PayRoll $payroll, array $input): void
    {
        $payroll->slip_bonus = (float) ($input['slip_bonus'] ?? 0);
        $payroll->slip_position_allowance = (float) ($input['slip_position_allowance'] ?? 0);
        $payroll->slip_welfare = (float) ($input['slip_welfare'] ?? 0);
        $payroll->slip_holiday_pay = (float) ($input['slip_holiday_pay'] ?? 0);
        $payroll->slip_travel_allowance = (float) ($input['slip_travel_allowance'] ?? 0);
        $payroll->slip_night_shift_allowance = (float) ($input['slip_night_shift_allowance'] ?? 0);
        $payroll->slip_diligence_allowance = (float) ($input['slip_diligence_allowance'] ?? 0);
        $payroll->slip_absence_deduction = (float) ($input['slip_absence_deduction'] ?? 0);
        $payroll->slip_housing_deduction = (float) ($input['slip_housing_deduction'] ?? 0);
        $payroll->slip_loan_deduction = (float) ($input['slip_loan_deduction'] ?? 0);
        $payroll->slip_extra_earnings = $this->slipManualLinesService->normalizeLineInput(
            $input['slip_extra_earnings'] ?? null
        );
        $payroll->slip_extra_deductions = $this->slipManualLinesService->normalizeLineInput(
            $input['slip_extra_deductions'] ?? null
        );
    }

    public function recalculateNetSalary(PayRoll $payroll): string
    {
        if (($payroll->payroll_kind ?? 'guard') !== 'user') {
            return (string) $payroll->salary;
        }

        $sd = $payroll->SalaryData();
        $gross = (float) preg_replace('/[^0-9.]/', '', $sd['total_salary'] ?? '0');
        $otPay = (float) ($sd['ot_pay'] ?? 0);
        $late = (float) ($sd['total_late_fine'] ?? 0);

        $manualEarn = $this->slipManualLinesService->totalManualEarnings($payroll);
        $manualDed = $this->slipManualLinesService->totalManualDeductions($payroll);

        [$withheldTax, $socialSecurity] = $this->withholdingAndSocialForPayroll($payroll, $gross, $otPay, $late);

        $withdraw = (float) $payroll->getWithdrawDeductions()['total'];
        $debt = (float) $payroll->getAcceptTheDebtDeductions()['total'];
        $stock = (float) $payroll->getStockRequisitionDeductions()['total'];

        $net = $gross + $otPay + $manualEarn - $late - $withdraw - $debt - $stock - $socialSecurity - $withheldTax - $manualDed;

        return (string) round(max(0, $net), 2);
    }

    /**
     * @return array{0: float, 1: float} [withholding_tax, social_security]
     */
    private function withholdingAndSocialForPayroll(
        PayRoll $payroll,
        float $grossSalary,
        float $otPay,
        float $totalLateFine
    ): array {
        $ud = $payroll->UserData;
        $guardDetail = optional($ud)->guards;
        $deductWithholdingTax = (bool) (optional($ud)->deduct_withholding_tax ?? optional($guardDetail)->deduct_withholding_tax);
        $deductSocialSecurity = (bool) (optional($ud)->deduct_social_security ?? optional($guardDetail)->deduct_social_security);

        $taxableBase = max(0, $grossSalary + $otPay - $totalLateFine);
        $withheldTax = $deductWithholdingTax
            ? round($taxableBase * (Pnd3Service::WITHHOLDING_RATE / 100), 2)
            : 0.0;

        $socialSecurity = 0.0;
        if ($deductSocialSecurity) {
            $socialSecurityBase = max(0, $grossSalary - $totalLateFine);
            if ($socialSecurityBase <= 1650) {
                $socialSecurity = 83;
            } elseif ($socialSecurityBase >= 17500) {
                $socialSecurity = 875;
            } else {
                $socialSecurity = round($socialSecurityBase * 0.05, 2);
            }
        }

        return [$withheldTax, $socialSecurity];
    }
}
