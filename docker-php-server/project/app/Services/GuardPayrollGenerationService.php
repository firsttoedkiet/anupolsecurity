<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Notification;
use App\Models\PayRoll;
use Carbon\Carbon;

/**
 * สร้าง payroll รปภ. หลายคนในงวดเดียว — ลด timeout โดยเลื่อน YTD sync และแจ้งเตือนออกจาก loop
 */
final class GuardPayrollGenerationService
{
    public function __construct(
        private GuardPayrollNetSalaryService $guardPayrollNetSalaryService,
        private GuardPayrollPaymentDateService $guardPayrollPaymentDateService,
        private GuardPayrollYtdAccumulatorService $guardPayrollYtdAccumulatorService,
        private HolidayPaySuggestion $holidayPaySuggestion,
        private StockRequisitionPayrollDeductionService $stockRequisitionPayrollDeductionService,
    ) {
    }

    /**
     * @param  array<int>  $guardUserIds
     * @return array{created_count: int, error_message: string, notification_skipped: bool}
     */
    public function generateForGuards(
        int $parentId,
        array $guardUserIds,
        string $startDate,
        string $endDate,
        string $payrollType,
        ?string $salaryMonth,
        ?callable $onNewPayroll = null,
    ): array {
        if ($guardUserIds === []) {
            return ['created_count' => 0, 'error_message' => '', 'notification_skipped' => false];
        }

        @set_time_limit(max(120, count($guardUserIds) * 10));

        $duplicatePayrolls = PayRoll::query()
            ->where('parent_id', $parentId)
            ->where(function ($q) {
                $q->where('payroll_kind', 'guard')->orWhereNull('payroll_kind');
            })
            ->whereIn('guard_id', $guardUserIds)
            ->whereDate('start_date', $startDate)
            ->whereDate('end_date', $endDate)
            ->where('status', 'Unpaid')
            ->orderBy('id')
            ->get();

        $canonicalPayrollByGuard = $duplicatePayrolls
            ->groupBy(fn ($p) => (int) $p->guard_id)
            ->map(fn ($group) => $group->first());

        $existingPayrollIds = $duplicatePayrolls->pluck('id')->unique()->values()->all();

        $attendanceByGuard = Attendance::query()
            ->whereIn('guard_id', $guardUserIds)
            ->where(function ($q) use ($existingPayrollIds) {
                $q->whereIn('generate_payroll', [0]);
                if ($existingPayrollIds !== []) {
                    $q->orWhereIn('generate_payroll', $existingPayrollIds);
                }
            })
            ->whereBetween('date', [$startDate, $endDate])
            ->whereNotNull('end_time')
            ->get()
            ->groupBy('guard_id');

        if ($attendanceByGuard->isEmpty()) {
            return ['created_count' => 0, 'error_message' => '', 'notification_skipped' => false];
        }

        $isBulk = $attendanceByGuard->count() > 1;
        $nextPayrollId = null;
        $createdCount = 0;
        $ytdGuardIds = [];
        $newPayrollIds = [];
        $calendarYear = (int) Carbon::parse($endDate)->year;
        $resolvedSalaryMonth = $salaryMonth ?: Carbon::parse($startDate)->format('Y-m');
        $paymentDate = $this->guardPayrollPaymentDateService->resolvePaymentDateForPeriod($endDate);

        foreach ($attendanceByGuard as $guardUserId => $rows) {
            $guardUserId = (int) $guardUserId;

            $existingForGuard = $canonicalPayrollByGuard->get($guardUserId);
            $isNewPayroll = $existingForGuard === null;

            if ($isNewPayroll) {
                $payRoll = new PayRoll();
                if ($nextPayrollId === null) {
                    $nextPayrollId = $this->nextPayrollId($parentId);
                } else {
                    $nextPayrollId++;
                }
                $payRoll->payroll_id = $nextPayrollId;
                $payRoll->payroll_kind = 'guard';
                $payRoll->parent_id = $parentId;
                $payRoll->status = 'Unpaid';
                if ($onNewPayroll !== null) {
                    $onNewPayroll($payRoll);
                }
            } else {
                $payRoll = $existingForGuard;
            }

            $payRoll->date_type = $payrollType;
            $payRoll->salary_month = $resolvedSalaryMonth;
            $payRoll->start_date = $startDate;
            $payRoll->end_date = $endDate;
            $payRoll->guard_id = $guardUserId;
            $payRoll->payment_date = $paymentDate;
            $payRoll->salary = '0';
            $payRoll->save();

            Attendance::query()
                ->where('guard_id', $guardUserId)
                ->whereBetween('date', [$startDate, $endDate])
                ->update(['generate_payroll' => $payRoll->id]);

            // TOR SYS-05.7: เติมค่าแนะนำค่าจ้างวันหยุดก่อนคิดยอดสุทธิ (เฉพาะสลิปที่สร้างใหม่/ช่องยังว่าง)
            if ($isNewPayroll) {
                $this->holidayPaySuggestion->applyIfEmpty($payRoll);
            }

            $payRoll->salary = $this->guardPayrollNetSalaryService->recalculateNetSalary($payRoll);
            $payRoll->saveQuietly();
            $this->stockRequisitionPayrollDeductionService->markSchedulesDeductedForPayroll($payRoll);

            PayRoll::query()
                ->where('parent_id', $parentId)
                ->where(function ($q) {
                    $q->where('payroll_kind', 'guard')->orWhereNull('payroll_kind');
                })
                ->where('guard_id', $guardUserId)
                ->whereDate('start_date', $startDate)
                ->whereDate('end_date', $endDate)
                ->where('status', 'Unpaid')
                ->where('id', '!=', $payRoll->id)
                ->delete();

            $ytdGuardIds[$guardUserId] = true;
            if ($isNewPayroll) {
                $newPayrollIds[] = (int) $payRoll->id;
            }
            $createdCount++;
        }

        foreach (array_keys($ytdGuardIds) as $guardId) {
            $this->guardPayrollYtdAccumulatorService->syncYearToDateTotals($parentId, (int) $guardId, $calendarYear);
        }

        $errorMessage = '';
        $notificationSkipped = false;
        if ($newPayrollIds !== []) {
            if ($isBulk && count($newPayrollIds) > 5) {
                $notificationSkipped = true;
            } else {
                $errorMessage = $this->sendPayslipCreateNotifications($parentId, $newPayrollIds);
            }
        }

        return [
            'created_count' => $createdCount,
            'error_message' => $errorMessage,
            'notification_skipped' => $notificationSkipped,
        ];
    }

    private function nextPayrollId(int $parentId): int
    {
        $latest = PayRoll::query()
            ->where('parent_id', $parentId)
            ->latest('id')
            ->value('payroll_id');

        return $latest !== null ? ((int) $latest) + 1 : 1;
    }

    /**
     * @param  array<int>  $payrollIds
     */
    private function sendPayslipCreateNotifications(int $parentId, array $payrollIds): string
    {
        $notification = Notification::query()
            ->where('parent_id', $parentId)
            ->where('module', 'payslip_create')
            ->first();

        if ($notification === null) {
            return '';
        }

        $setting = settings();
        $errorMessage = '';
        $payrolls = PayRoll::query()
            ->with('UserData:id,email,phone_number')
            ->whereIn('id', $payrollIds)
            ->get();

        foreach ($payrolls as $payRoll) {
            $notificationResponse = MessageReplace($notification, $payRoll->id);
            $datas = [
                'subject' => $notificationResponse['subject'],
                'message' => $notificationResponse['message'],
                'module' => 'payslip_create',
                'logo' => $setting['company_logo'] ?? '',
            ];

            if ((int) $notification->enabled_email === 1) {
                $to = optional($payRoll->UserData)->email;
                if ($to) {
                    $response = commonEmailSend($to, $datas);
                    if (($response['status'] ?? '') === 'error') {
                        $errorMessage = (string) ($response['message'] ?? '');
                    }
                }
            }

            if ((int) $notification->enabled_sms === 1 && ! empty(optional($payRoll->UserData)->phone_number)) {
                $twilioSid = getSettingsValByName('twilio_sid');
                if ($twilioSid) {
                    send_twilio_msg(optional($payRoll->UserData)->phone_number, $notificationResponse['sms_message']);
                }
            }
        }

        return $errorMessage;
    }
}
