<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResignationForm extends Model
{
    public const PREFIX_MR = 'mr';

    public const PREFIX_MRS = 'mrs';

    public const PREFIX_MISS = 'miss';

    public const MD_APPROVED = 'approved';

    public const MD_DISAPPROVED = 'disapproved';

    public const WAGE_SLIP_COMPLIANT = 'compliant';

    public const WAGE_SLIP_VIOLATION = 'violation';

    /** @var array<string, string> */
    public static array $mdApprovalStatuses = [
        self::MD_APPROVED => 'อนุมัติ',
        self::MD_DISAPPROVED => 'ไม่อนุมัติ',
    ];

    /** @var array<string, string> */
    public static array $titlePrefixes = [
        self::PREFIX_MR => 'นาย',
        self::PREFIX_MRS => 'นาง',
        self::PREFIX_MISS => 'นางสาว',
    ];

    /** @var array<string, string> */
    public static array $wageSlipComplianceOptions = [
        self::WAGE_SLIP_COMPLIANT => 'ถูกต้องตามระเบียบ',
        self::WAGE_SLIP_VIOLATION => 'ผิดระเบียบและยินยอมให้ตัดเงินประกัน',
    ];

    protected $fillable = [
        'form_no',
        'employee_user_id',
        'title_prefix',
        'full_name',
        'employee_code',
        'position',
        'department',
        'phone',
        'form_date',
        'resign_effective_date',
        'final_wage_appointment_date',
        'final_wage_appointment_time',
        'wage_slip_compliance',
        'appointment_officer_name',
        'appointment_officer_signature',
        'wage_slip_finance_inquiry_phone',
        'resignation_reason',
        'applicant_signature',
        'operations_staff_signature',
        'operations_manager_signature',
        'hr_signature',
        'finance_signature',
        'managing_director_signature',
        'operations_staff_signed_date',
        'operations_manager_signed_date',
        'hr_work_start_date',
        'hr_tenure_years',
        'hr_tenure_months',
        'hr_tenure_days',
        'hr_resignation_reason_note',
        'hr_signed_date',
        'finance_advance_amount',
        'finance_uniform_cost',
        'finance_violation_deduction',
        'finance_other_note',
        'finance_signed_date',
        'md_approval_status',
        'md_signed_date',
        'parent_id',
        'created_by',
    ];

    protected $casts = [
        'form_date' => 'date',
        'resign_effective_date' => 'date',
        'final_wage_appointment_date' => 'date',
        'operations_staff_signed_date' => 'date',
        'operations_manager_signed_date' => 'date',
        'hr_work_start_date' => 'date',
        'hr_signed_date' => 'date',
        'finance_signed_date' => 'date',
        'md_signed_date' => 'date',
        'finance_advance_amount' => 'decimal:2',
        'finance_uniform_cost' => 'decimal:2',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employee_user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function generateFormNo(int $parentId): string
    {
        $count = static::where('parent_id', $parentId)->count();
        $next = $count + 1;
        $year = (int) date('Y') + 543;

        return 'RESIGN-' . $year . '-' . str_pad((string) $next, 5, '0', STR_PAD_LEFT);
    }

    /** @return array{day: string, month: string, year: string} */
    public static function buddhistDateParts(?Carbon $date): array
    {
        if ($date === null) {
            return ['day' => '', 'month' => '', 'year' => ''];
        }

        $months = [
            1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม', 4 => 'เมษายน',
            5 => 'พฤษภาคม', 6 => 'มิถุนายน', 7 => 'กรกฎาคม', 8 => 'สิงหาคม',
            9 => 'กันยายน', 10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม',
        ];

        return [
            'day' => (string) $date->day,
            'month' => $months[$date->month] ?? '',
            'year' => (string) ($date->year + 543),
        ];
    }

    public function titlePrefixThai(): string
    {
        return self::$titlePrefixes[$this->title_prefix] ?? '';
    }
}
