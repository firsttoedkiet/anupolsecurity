<?php

namespace App\Models;

use App\Models\Concerns\HasRunningNumber;
use Illuminate\Database\Eloquent\Model;

class UniformReturn extends Model
{
    use HasRunningNumber;

    protected static array $runningNumbers = ['return_no' => 'generateReturnNo'];

    protected $fillable = [
        'parent_id',
        'return_no',
        'guard_user_id',
        'source_requisition_id',
        'stock_item_id',
        'second_hand_stock_item_id',
        'quantity',
        'condition_status',
        'rejection_reason',
        'disposition_notes',
        'months_worked',
        'original_price',
        'refund_rate',
        'refund_amount',
        'credit_amount',
        'credit_applied_to_payroll',
        'resale_price',
        'repair_cost',
        'accounting_status',
        'approval_status',
        'proposed_by',
        'revised_by',
        'intake_counted_qty',
        'intake_condition',
        'approved_by',
        'approved_at',
        'employee_agreed',
        'employee_agreed_at',
        'employee_agreed_by',
        'employee_agreement_proof',
        'finance_paid_amount',
        'approval_signature',
        'sendback_reason',
        'warehouse_verified_at',
        'warehouse_verified_by',
        'warehouse_intake_status',
        'finance_review_status',
        'finance_payment_info',
        'finance_paid_at',
        'finance_paid_by',
        'finance_payment_proof',
        'item_return_status',
        'item_returned_by',
        'item_returned_at',
        'item_return_note',
        'item_return_ack_by',
        'item_return_ack_at',
        'item_return_proof',
        'returned_at',
        'created_by',
        'notes',
        'photo_paths',
    ];

    protected $casts = [
        'parent_id' => 'integer',
        'guard_user_id' => 'integer',
        'stock_item_id' => 'integer',
        'second_hand_stock_item_id' => 'integer',
        'quantity' => 'integer',
        'months_worked' => 'integer',
        'original_price' => 'decimal:2',
        'refund_rate' => 'decimal:4',
        'refund_amount' => 'decimal:2',
        'credit_amount' => 'decimal:2',
        'credit_applied_to_payroll' => 'boolean',
        'resale_price' => 'decimal:2',
        'repair_cost' => 'decimal:2',
        'approved_at' => 'datetime',
        'employee_agreed' => 'boolean',
        'employee_agreed_at' => 'datetime',
        'warehouse_verified_at' => 'datetime',
        'warehouse_verified_by' => 'integer',
        'finance_paid_at' => 'datetime',
        'finance_paid_by' => 'integer',
        'returned_at' => 'date',
        'item_returned_at' => 'datetime',
        'item_return_ack_at' => 'datetime',
        'created_by' => 'integer',
        'photo_paths' => 'array',
    ];

    public static $accountingStatuses = [
        'pending_accounting' => 'รอส่งบัญชี',
        'settled' => 'ส่งบัญชี/เคลียร์ยอดแล้ว',
    ];

    public static $intakeConditions = [
        'usable' => 'สภาพใช้งานได้ตามที่อนุมัติ',
        'damaged' => 'สภาพไม่ตรงกับที่อนุมัติ',
    ];

    public static $financeReviewStatuses = [
        'pending' => 'ยังไม่จ่าย',
        'payment_pending' => 'รอยืนยันผลการจ่าย',
        'failed' => 'จ่ายไม่สำเร็จ',
        'fix_required' => 'พักจ่าย รอแก้ไข',
        'paid' => 'จ่ายเงินแล้ว',
    ];

    /** ขั้นที่กำลังรอ ใช้แสดงในรายการและภาพรวม */
    public function stageLabel(): string
    {
        return match (true) {
            $this->item_return_status === 'pending' => 'รอคลังคืนชุดให้พนักงาน',
            $this->item_return_status === 'returned' => 'รอพนักงานรับทราบ',
            $this->item_return_status === 'acknowledged' => 'คืนชุดแล้ว ปิดคำขอ',
            $this->approval_status === 'requested' => 'รอคลังตรวจสภาพ',
            $this->approval_status === 'cancelled' => 'พนักงานไม่ตกลง',
            $this->approval_status === 'rejected' => 'ไม่อนุมัติ',
            $this->approval_status === 'sent_back' => 'ส่งกลับแก้ไข',
            $this->finance_review_status === 'paid' && $this->hasPayoutCorrections() => 'ปิดแล้ว (มีการแก้ไขการจ่าย)',
            $this->finance_review_status === 'paid' => 'จ่ายเงินแล้ว',
            $this->finance_review_status === 'fix_required' => 'การเงินส่งกลับตรวจ',
            $this->approval_status === 'approved' && $this->warehouse_intake_status !== 'received' => 'รอรับเข้าคลัง',
            $this->finance_review_status === 'payment_pending' => 'รอยืนยันผลการจ่าย',
            $this->finance_review_status === 'failed' => 'จ่ายไม่สำเร็จ',
            $this->approval_status === 'approved' => 'รอจ่ายเงิน',
            $this->employee_agreed === null => 'รอพนักงานตกลง',
            default => 'รออนุมัติ',
        };
    }

    public function guardUser()
    {
        return $this->belongsTo(User::class, 'guard_user_id');
    }

    public function payoutCorrections()
    {
        return $this->hasMany(UniformReturnPayoutCorrection::class)->orderByDesc('id');
    }

    public function hasPayoutCorrections(): bool
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('uniform_return_payout_corrections')) {
            return false;
        }
        if ($this->relationLoaded('payoutCorrections')) {
            return $this->payoutCorrections->isNotEmpty();
        }

        return $this->payoutCorrections()->exists();
    }

    public function stockItem()
    {
        return $this->belongsTo(StockItem::class, 'stock_item_id');
    }

    public function secondHandStockItem()
    {
        return $this->belongsTo(StockItem::class, 'second_hand_stock_item_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function generateReturnNo(int $parentId): string
    {
        $prefix = 'URN-' . date('m') . '-';

        return $prefix . str_pad((string) static::nextRunningNumber('return_no', $prefix, $parentId), 4, '0', STR_PAD_LEFT);
    }
}
