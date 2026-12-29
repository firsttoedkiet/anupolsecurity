<?php

namespace App\Models;

use App\Models\Concerns\HasRunningNumber;
use Illuminate\Database\Eloquent\Model;

class StockCount extends Model
{
    use HasRunningNumber;

    protected static array $runningNumbers = ['count_no' => 'generateCountNo'];

    protected $fillable = [
        'parent_id',
        'count_no',
        'accounting_ref',
        'accounting_recorded_by',
        'accounting_recorded_at',
        'warehouse_id',
        'count_date',
        'status',
        'warehouse_keeper_id',
        'counted_by',
        'verified_by',
        'approved_by',
        'counted_at',
        'verified_at',
        'approved_at',
        'reject_reason',
        'recount_count',
        'freeze_stock_movements',
        'hold_reason',
        'held_by',
        'held_at',
        'evidence_path',
        'created_by',
    ];

    protected $casts = [
        'parent_id' => 'integer',
        'warehouse_id' => 'integer',
        'count_date' => 'date',
        'warehouse_keeper_id' => 'integer',
        'counted_by' => 'integer',
        'verified_by' => 'integer',
        'approved_by' => 'integer',
        'counted_at' => 'datetime',
        'verified_at' => 'datetime',
        'approved_at' => 'datetime',
        'recount_count' => 'integer',
        'freeze_stock_movements' => 'boolean',
        'held_by' => 'integer',
        'held_at' => 'datetime',
        'accounting_recorded_at' => 'datetime',
        'created_by' => 'integer',
    ];

    public static $statuses = [
        'draft' => 'รอนับสต็อก',
        'recount' => 'ส่งกลับให้นับซ้ำ',
        'counted' => 'นับแล้ว (รอผู้ตรวจสอบคนที่ 2)',
        'verified_pending_approval' => 'ทวนสอบแล้ว (รออนุมัติปรับยอด)',
        'on_hold' => 'พักรายการ (รอตรวจสอบ)',
        'verified' => 'ยืนยันและปรับยอดแล้ว',
        'rejected' => 'ปฏิเสธ/ให้นับใหม่',
        'cancelled' => 'ยกเลิก',
    ];

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function items()
    {
        return $this->hasMany(StockCountItem::class);
    }

    public function warehouseKeeper()
    {
        return $this->belongsTo(User::class, 'warehouse_keeper_id');
    }

    public function counter()
    {
        return $this->belongsTo(User::class, 'counted_by');
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** ใบที่ปรับยอดแล้วและมีมูลค่าส่วนต่าง แต่การเงินยังไม่ลงเลขอ้างอิงบัญชี */
    public function needsAccounting(): bool
    {
        return $this->status === 'verified'
            && !$this->accounting_ref
            && $this->items->contains(fn ($item) => $item->variance_value !== null);
    }

    public function accountant()
    {
        return $this->belongsTo(User::class, 'accounting_recorded_by');
    }

    public function holder()
    {
        return $this->belongsTo(User::class, 'held_by');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function generateCountNo(int $parentId): string
    {
        $prefix = 'CNT-' . date('m') . '-';

        return $prefix . str_pad((string) static::nextRunningNumber('count_no', $prefix, $parentId), 4, '0', STR_PAD_LEFT);
    }
}
