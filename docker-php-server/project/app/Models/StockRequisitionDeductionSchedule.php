<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** งวดหักเงินเดือนหนึ่งครั้งของใบเบิก */
class StockRequisitionDeductionSchedule extends Model
{
    public const SCHEDULED = 'scheduled';
    public const DEDUCTED = 'deducted';
    public const SETTLED_CASH = 'settled_cash';
    public const CANCELLED = 'cancelled';

    /** สถานะที่กินโควตาเพดานและนำไปหักเงินเดือน */
    public const COUNTED = [self::SCHEDULED, self::DEDUCTED];

    public static array $statuses = [
        self::SCHEDULED => 'รอหัก',
        self::DEDUCTED => 'หักแล้ว',
        self::SETTLED_CASH => 'ชำระเงินสดแล้ว',
        self::CANCELLED => 'ยกเลิก',
    ];

    protected $fillable = [
        'parent_id',
        'stock_requisition_id',
        'receipt_id',
        'guard_user_id',
        'scheduled_date',
        'iso_year_week',
        'year_month',
        'planned_amount',
        'actual_deducted_amount',
        'payroll_id',
        'status',
    ];

    protected $casts = [
        'scheduled_date' => 'date',
        'planned_amount' => 'decimal:2',
        'actual_deducted_amount' => 'decimal:2',
    ];

    public function requisition()
    {
        return $this->belongsTo(StockRequisition::class, 'stock_requisition_id');
    }

    public function receipt()
    {
        return $this->belongsTo(StockRequisitionReceipt::class, 'receipt_id');
    }

    public function payroll()
    {
        return $this->belongsTo(PayRoll::class, 'payroll_id');
    }

    public function guardUser()
    {
        return $this->belongsTo(User::class, 'guard_user_id');
    }
}
