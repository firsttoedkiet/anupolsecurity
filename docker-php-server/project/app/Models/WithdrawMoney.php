<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Concerns\AuditableChanges;
use App\Models\Concerns\RecordsApprovalDecisions;
use App\Models\Concerns\Voidable;
use Illuminate\Database\Eloquent\Model;

class WithdrawMoney extends Model
{
    use HasFactory, AuditableChanges, Voidable, RecordsApprovalDecisions;

    protected $table = 'withdraw_money';

    public const TYPE_NORMAL = 'normal';
    public const TYPE_CASH = 'cash';
    /** เบิกเงินพนักงานออฟฟิต (ไม่ใช่ รปภ.) */
    public const TYPE_NON_SECURITY_GUARD = 'non_security_guard';
    public const TYPE_RENT_WITHDRAW = 'rent_withdraw';
    public const TYPE_MTS_SALARY = 'mts_salary';
    public const TYPE_FUEL_WITHDRAW = 'fuel_withdraw';

    /** ประเภทที่ยังไม่นำไปหักในเงินเดือน (Payroll) */
    public const TYPES_EXCLUDED_FROM_PAYROLL_DEDUCTION = [
        self::TYPE_CASH,
        self::TYPE_RENT_WITHDRAW,
        self::TYPE_MTS_SALARY,
        self::TYPE_FUEL_WITHDRAW,
    ];

    public static function withdrawalTypeLabel(?string $type): string
    {
        return match ($type) {
            self::TYPE_CASH => 'เบิกเงินสด',
            self::TYPE_NON_SECURITY_GUARD => 'พนักงานออฟฟิต (เบิกจันทร์)',
            self::TYPE_RENT_WITHDRAW => 'เบิกค่าห้องเช่า',
            self::TYPE_MTS_SALARY => 'เงินเบิกเงินเดือน มทส.',
            self::TYPE_FUEL_WITHDRAW => 'เบิกค่าน้ำมัน',
            default => 'เบิกเงิน',
        };
    }

    protected $fillable = [
        'guard_id',
        'withdrawal_type',
        'amount',
        'withdraw_date',
        'tier',
        'parent_id',
        'status',
        'notes',
        'request_attachment',
        'request_attachment_original',
        'approved_by',
        'approved_at',
        'reject_reason',
    ];

    protected $casts = [
        'withdraw_date' => 'date',
        'amount' => 'decimal:2',
    ];

    public function userData()
    {
        return $this->hasOne(User::class, 'id', 'guard_id');
    }
}
