<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UniformReturn extends Model
{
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
        'approved_by',
        'approved_at',
        'employee_agreed',
        'employee_agreed_at',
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
        'returned_at',
        'created_by',
        'notes',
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
        'created_by' => 'integer',
    ];

    public static $accountingStatuses = [
        'pending_accounting' => 'รอส่งบัญชี',
        'settled' => 'ส่งบัญชี/เคลียร์ยอดแล้ว',
    ];

    public function guardUser()
    {
        return $this->belongsTo(User::class, 'guard_user_id');
    }

    public function stockItem()
    {
        return $this->belongsTo(StockItem::class, 'stock_item_id');
    }

    public function secondHandStockItem()
    {
        return $this->belongsTo(StockItem::class, 'second_hand_stock_item_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function generateReturnNo(int $parentId): string
    {
        $month = date('m');
        $year = date('Y');
        $prefix = 'URN-' . $month . '-';

        $existingNos = static::where('parent_id', $parentId)
            ->whereYear('created_at', $year)
            ->where('return_no', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->lockForUpdate()
            ->pluck('return_no');

        $maxSeq = 0;
        foreach ($existingNos as $no) {
            if (is_string($no) && str_starts_with($no, $prefix)) {
                $suffix = substr($no, strlen($prefix));
                if (ctype_digit($suffix)) {
                    $seq = (int) $suffix;
                    if ($seq > $maxSeq) {
                        $maxSeq = $seq;
                    }
                }
            }
        }

        return $prefix . str_pad((string) ($maxSeq + 1), 4, '0', STR_PAD_LEFT);
    }
}
