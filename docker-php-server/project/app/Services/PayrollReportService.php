<?php

namespace App\Services;

use App\Models\Guard;
use App\Models\PayRoll;
use App\Models\User;
use App\Models\WithdrawMoney;
use Illuminate\Support\Collection;

class PayrollReportService
{
    public const COMPANY_NAME_MAX_LENGTH = 25;

    public const ACCOUNT_NAME_MAX_LENGTH = 35;

    public const COMPANY_ACCOUNT_LENGTH = 10;

    public const REPORT_TYPE_SALARY = 'salary';

    public const REPORT_TYPE_WITHDRAW_ALL = 'withdraw_all';

    public const REPORT_TYPE_WITHDRAW_DAILY = 'withdraw_daily';

    public const REPORT_TYPE_WITHDRAW_WEEKLY = 'withdraw_weekly';

    public const REPORT_TYPE_WITHDRAW_MONTHLY = 'withdraw_monthly';

    /**
     * @return array<string, string>
     */
    public static function getReportTypeOptions(): array
    {
        return [
            self::REPORT_TYPE_SALARY => __('รายงานเงินเดือน'),
            self::REPORT_TYPE_WITHDRAW_ALL => __('รายงานเงินเบิกทั้งหมด'),
            self::REPORT_TYPE_WITHDRAW_DAILY => __('รายงานเงินเบิกรายวัน'),
            self::REPORT_TYPE_WITHDRAW_WEEKLY => __('รายงานเงินเบิกรายสัปดาห์'),
            self::REPORT_TYPE_WITHDRAW_MONTHLY => __('รายงานเงินเบิกรายเดือน'),
        ];
    }

    /**
     * ดึงรายการช่วงวันที่ที่มี Payroll สำหรับ dropdown
     *
     * @return Collection<int, object{start_date: string, end_date: string, label: string}>
     */
    public function getAvailablePeriods(int $parentId): Collection
    {
        $rows = PayRoll::query()
            ->where('parent_id', $parentId)
            ->select('start_date', 'end_date')
            ->selectRaw("SUM(CASE WHEN COALESCE(payroll_kind, 'guard') = 'user' THEN 1 ELSE 0 END) as user_payroll_count")
            ->selectRaw("SUM(CASE WHEN COALESCE(payroll_kind, 'guard') = 'guard' THEN 1 ELSE 0 END) as guard_payroll_count")
            ->groupBy('start_date', 'end_date')
            ->orderByDesc('start_date')
            ->get();

        return $rows->map(function ($row) {
            $base = $row->start_date.' - '.$row->end_date;
            $u = (int) ($row->user_payroll_count ?? 0);
            $g = (int) ($row->guard_payroll_count ?? 0);
            $suffix = '';
            if ($u > 0 && $g > 0) {
                $suffix = ' ('.__('Guard payroll short').' + '.__('User payroll short').')';
            } elseif ($u > 0) {
                $suffix = ' ('.__('User payroll short').')';
            }

            return (object) [
                'start_date' => $row->start_date,
                'end_date' => $row->end_date,
                'label' => $base.$suffix,
            ];
        });
    }

    /**
     * ดึงข้อมูลรายงานโอนเงินรูปแบบธนาคาร (TMB format)
     *
     * @param string $reportType salary|withdraw_all|withdraw_daily|withdraw_weekly|withdraw_monthly
     * @return array{
     *   company_name: string,
     *   company_account: string,
     *   effective_date: string,
     *   rows: Collection,
     *   total_count: int,
     *   total_amount: float,
     *   excluded_count: int,
     *   excluded_guards: array,
     *   report_type: string,
     *   guard_payroll_included_count?: int,
     *   user_payroll_included_count?: int
     * }
     */
    public function getBankTransferReportData(
        int $parentId,
        string $startDate,
        string $endDate,
        ?string $effectiveDate = null,
        string $reportType = self::REPORT_TYPE_SALARY
    ): array {
        $settings = settings();
        $companyName = $settings['company_name'] ?? '';
        $companyName = mb_substr($companyName, 0, self::COMPANY_NAME_MAX_LENGTH);

        $companyAccount = ($settings['company_payroll_account'] ?? null) ?: ($settings['bank_account_number'] ?? '');
        $companyAccount = $this->normalizeAccountNumber($companyAccount, self::COMPANY_ACCOUNT_LENGTH);

        $effectiveDate = $effectiveDate ?: date('d/m/Y');

        if ($reportType === self::REPORT_TYPE_SALARY) {
            return $this->getSalaryReportData($parentId, $startDate, $endDate, $companyName, $companyAccount, $effectiveDate);
        }

        return $this->getWithdrawReportData($parentId, $startDate, $endDate, $companyName, $companyAccount, $effectiveDate, $reportType);
    }

    /**
     * รายงานเงินเดือน จาก pay_rolls
     */
    private function getSalaryReportData(
        int $parentId,
        string $startDate,
        string $endDate,
        string $companyName,
        string $companyAccount,
        string $effectiveDate
    ): array {
        $payrolls = PayRoll::query()
            ->where('parent_id', $parentId)
            ->where('start_date', $startDate)
            ->where('end_date', $endDate)
            ->with('UserData')
            ->orderByRaw("CASE WHEN COALESCE(payroll_kind, 'guard') = 'user' THEN 1 ELSE 0 END")
            ->orderBy('guard_id')
            ->get();

        $rows = collect();
        $excludedGuards = [];
        $excludedCount = 0;
        $guardPayrollIncluded = 0;
        $userPayrollIncluded = 0;

        foreach ($payrolls as $payroll) {
            $recipient = $this->resolveSalaryReportRecipient($payroll, $parentId);

            if ($recipient === null) {
                $excludedCount++;
                $excludedGuards[] = $this->labelForExcludedPayrollRow($payroll);
                continue;
            }

            if (($payroll->payroll_kind ?? 'guard') === 'user') {
                $userPayrollIncluded++;
            } else {
                $guardPayrollIncluded++;
            }

            $rows->push((object) [
                'sequence' => $rows->count() + 1,
                'account_name' => $recipient['account_name'],
                'bank_name' => $recipient['bank_name'] ?? '',
                'account_number' => $recipient['account_number'],
                'amount' => (float) $payroll->salary,
            ]);
        }

        return [
            'company_name' => $companyName,
            'company_account' => $companyAccount,
            'effective_date' => $effectiveDate,
            'rows' => $rows,
            'total_count' => $rows->count(),
            'total_amount' => round($rows->sum('amount'), 2),
            'excluded_count' => $excludedCount,
            'excluded_guards' => $excludedGuards,
            'report_type' => self::REPORT_TYPE_SALARY,
            'guard_payroll_included_count' => $guardPayrollIncluded,
            'user_payroll_included_count' => $userPayrollIncluded,
        ];
    }

    /**
     * เลขบัญชีโอนเงินเดือน
     * - บัญชีเงินเดือนผู้ใช้ (user_payroll / payroll_kind = user): ใช้เลขบัญชีใน users ก่อน แล้วค่อย guards
     * - บัญชีรปภ.: ใช้เฉพาะ guards
     *
     * @return array{account_name: string, account_number: string, bank_name: string}|null
     */
    private function resolveSalaryReportRecipient(PayRoll $payroll, int $parentId): ?array
    {
        $isUserPayroll = (($payroll->payroll_kind ?? 'guard') === 'user');

        if ($isUserPayroll) {
            $fromUser = $this->recipientBankFromUserPayrollEmployee($payroll, $parentId);
            if ($fromUser !== null) {
                return $fromUser;
            }
        }

        $guard = Guard::query()
            ->where('user_id', $payroll->guard_id)
            ->where('parent_id', $parentId)
            ->first();

        if ($guard !== null) {
            $accountNumber = $this->normalizeAccountNumber($guard->bank_account_number ?? '', self::COMPANY_ACCOUNT_LENGTH);
            if ($accountNumber !== '') {
                return [
                    'account_name' => mb_substr($guard->display_name, 0, self::ACCOUNT_NAME_MAX_LENGTH),
                    'account_number' => $accountNumber,
                    'bank_name' => trim((string) ($guard->bank_name ?? '')),
                ];
            }
        }

        return null;
    }

    /**
     * ข้อมูลบัญชีจากผู้ใช้ (โมดูล user_payroll / ตาราง users)
     *
     * @return array{account_name: string, account_number: string, bank_name: string}|null
     */
    private function recipientBankFromUserPayrollEmployee(PayRoll $payroll, int $parentId): ?array
    {
        $user = $payroll->UserData;
        if ($user === null || (int) $user->parent_id !== $parentId) {
            return null;
        }

        $accountNumber = $this->normalizeAccountNumber($user->bank_account_number ?? '', self::COMPANY_ACCOUNT_LENGTH);
        if ($accountNumber === '') {
            return null;
        }

        $holder = trim((string) ($user->bank_account_holder ?? ''));
        $accountName = $holder !== '' ? $holder : (string) ($user->name ?? '');
        $accountName = mb_substr($accountName, 0, self::ACCOUNT_NAME_MAX_LENGTH);

        $bankName = '';
        $linkedGuard = Guard::query()
            ->where('user_id', $user->id)
            ->where('parent_id', $parentId)
            ->first();
        if ($linkedGuard !== null) {
            $bankName = trim((string) ($linkedGuard->bank_name ?? ''));
        }

        return [
            'account_name' => $accountName,
            'account_number' => $accountNumber,
            'bank_name' => $bankName,
        ];
    }

    private function labelForExcludedPayrollRow(PayRoll $payroll): string
    {
        $guard = Guard::query()
            ->where('user_id', $payroll->guard_id)
            ->where('parent_id', $payroll->parent_id)
            ->first();

        if ($guard !== null) {
            return $guard->display_name;
        }

        $user = $payroll->relationLoaded('UserData') ? $payroll->UserData : null;
        if ($user === null) {
            $user = User::query()->find($payroll->guard_id);
        }

        return $user?->name ?? (string) $payroll->guard_id;
    }

    /**
     * tier ตาม WithdrawMoneyService: new=รายวัน, under_2_months=รายสัปดาห์, over_2_months=รายเดือน
     */
    private static function getTierForReportType(string $reportType): ?string
    {
        return match ($reportType) {
            self::REPORT_TYPE_WITHDRAW_ALL => null,
            self::REPORT_TYPE_WITHDRAW_DAILY => 'new',
            self::REPORT_TYPE_WITHDRAW_WEEKLY => 'under_2_months',
            self::REPORT_TYPE_WITHDRAW_MONTHLY => 'over_2_months',
            default => null,
        };
    }

    /**
     * รายงานเงินเบิก จาก withdraw_money (รายวัน/สัปดาห์/เดือน)
     */
    private function getWithdrawReportData(
        int $parentId,
        string $startDate,
        string $endDate,
        string $companyName,
        string $companyAccount,
        string $effectiveDate,
        string $reportType
    ): array {
        $query = WithdrawMoney::where('parent_id', $parentId)
            ->where('status', 'Approved')
            ->whereBetween('withdraw_date', [$startDate, $endDate]);

        $tier = self::getTierForReportType($reportType);
        if ($tier !== null) {
            $query->where('tier', $tier);
        }

        $withdrawals = $query
            ->selectRaw('guard_id, SUM(amount) as total_amount')
            ->groupBy('guard_id')
            ->orderBy('guard_id')
            ->get();

        $rows = collect();
        $excludedGuards = [];
        $excludedCount = 0;

        foreach ($withdrawals as $w) {
            $guard = Guard::where('user_id', $w->guard_id)->first();
            $accountNumber = $guard ? $this->normalizeAccountNumber($guard->bank_account_number ?? '', 10) : '';

            if ($accountNumber === '') {
                $excludedCount++;
                $excludedGuards[] = $guard ? $guard->display_name : (optional(User::find($w->guard_id))->name ?? $w->guard_id);
                continue;
            }

            $accountName = $guard ? $guard->display_name : (optional(User::find($w->guard_id))->name ?? '');
            $accountName = mb_substr($accountName, 0, self::ACCOUNT_NAME_MAX_LENGTH);

            $rows->push((object) [
                'sequence' => $rows->count() + 1,
                'account_name' => $accountName,
                'bank_name' => trim((string) ($guard->bank_name ?? '')),
                'account_number' => $accountNumber,
                'amount' => (float) $w->total_amount,
            ]);
        }

        return [
            'company_name' => $companyName,
            'company_account' => $companyAccount,
            'effective_date' => $effectiveDate,
            'rows' => $rows,
            'total_count' => $rows->count(),
            'total_amount' => round($rows->sum('amount'), 2),
            'excluded_count' => $excludedCount,
            'excluded_guards' => $excludedGuards,
            'report_type' => $reportType,
        ];
    }

    /**
     * Normalize account number to digits only, pad or trim to max length
     */
    private function normalizeAccountNumber(string $number, int $maxLength): string
    {
        $digits = preg_replace('/\D/', '', $number);
        if (strlen($digits) > $maxLength) {
            return substr($digits, 0, $maxLength);
        }
        return $digits;
    }
}
