<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockCount extends Model
{
    protected $fillable = [
        'parent_id',
        'count_no',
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
        $month = date('m');
        $prefix = 'CNT-' . $month . '-';

        $latest = static::where('parent_id', $parentId)
            ->whereYear('created_at', date('Y'))
            ->where('count_no', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->lockForUpdate()
            ->value('count_no');

        $nextSeq = 1;
        if (is_string($latest) && preg_match('/-(\d+)$/', $latest, $matches)) {
            $nextSeq = ((int) $matches[1]) + 1;
        }

        return $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
    }
}
