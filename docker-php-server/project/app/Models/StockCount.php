<?php

namespace App\Models;

use App\Models\Concerns\HasRunningNumber;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class StockCount extends Model
{
    use HasRunningNumber;

    protected static array $runningNumbers = ['count_no' => 'generateCountNo'];

    protected $fillable = [
        'parent_id',
        'count_no',
        'cycle_type',
        'cycle_label',
        'accounting_ref',
        'accounting_recorded_by',
        'accounting_recorded_at',
        'warehouse_id',
        'count_date',
        'cutoff_at',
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
        'variance_explained_by',
        'variance_explained_at',
        'disbursement_issue',
        'faulty_requisition_id',
        'created_by',
    ];

    protected $casts = [
        'parent_id' => 'integer',
        'warehouse_id' => 'integer',
        'count_date' => 'date',
        'cutoff_at' => 'datetime',
        'variance_explained_at' => 'datetime',
        'disbursement_issue' => 'boolean',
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
        'rejected' => 'ไม่อนุมัติ (ให้นับใหม่)',
        'cancelled' => 'ยกเลิก',
    ];

    public static $cycleTypes = [
        'monthly' => 'ประจำเดือน',
        'quarterly' => 'รายไตรมาส',
        'annual' => 'ประจำปี',
        'spot_check' => 'สุ่มตรวจ',
        'ad_hoc' => 'ตรวจนับพิเศษ',
    ];

    /** ชื่อรอบที่ใช้เมื่อผู้ใช้ไม่ได้ตั้งเอง */
    public static function defaultCycleLabel(string $cycleType, Carbon $date): string
    {
        return match ($cycleType) {
            'quarterly' => 'ไตรมาส ' . $date->quarter . '/' . btDate($date, 'Y'),
            'annual' => 'ประจำปี ' . btDate($date, 'Y'),
            'spot_check' => 'สุ่มตรวจ ' . btDate($date),
            'ad_hoc' => 'ตรวจนับพิเศษ ' . btDate($date),
            default => 'ประจำเดือน ' . btDate($date, 'm/Y'),
        };
    }

    public function cycleTypeLabel(): string
    {
        return __(self::$cycleTypes[$this->cycle_type] ?? '-');
    }

    public function coCounters()
    {
        return $this->belongsToMany(User::class, 'stock_count_co_counters')->withTimestamps()->orderBy('users.name');
    }

    public function histories()
    {
        return $this->hasMany(StockCountHistory::class)->orderByDesc('occurred_at')->orderByDesc('id');
    }

    /** ก่อนส่งผลนับต้องไม่บอกยอดระบบหรือผลต่าง เพราะเป็นการนับแบบไม่เห็นยอดระบบ */
    public function showsCountResult(): bool
    {
        return in_array($this->status, ['counted', 'verified_pending_approval', 'on_hold', 'verified'], true);
    }

    /** ผลนับรายสินค้า ณ ตอนนี้ สำหรับเก็บในประวัติ */
    public function itemsSnapshot(): array
    {
        return $this->items->map(fn (StockCountItem $item) => [
            'stock_item_id' => (int) $item->stock_item_id,
            'equipment_code' => $item->stockItem?->equipment_code,
            'item_name' => $item->stockItem?->documentName(),
            'system_qty' => (int) $item->system_qty,
            'counted_qty' => $item->counted_qty === null ? null : (int) $item->counted_qty,
            'diff_qty' => (int) $item->diff_qty,
            'item_condition' => $item->item_condition,
            'adjustment_reason' => $item->adjustment_reason,
        ])->values()->all();
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function items()
    {
        return $this->hasMany(StockCountItem::class);
    }

    public function faultyRequisition()
    {
        return $this->belongsTo(StockRequisition::class, 'faulty_requisition_id');
    }

    public function varianceExplainer()
    {
        return $this->belongsTo(User::class, 'variance_explained_by');
    }

    /** @return \Illuminate\Support\Collection<int, StockCountItem> */
    public function varianceItems()
    {
        return $this->items->filter(fn ($item) => $item->counted_qty !== null && (int) $item->diff_qty !== 0);
    }

    /** พบผลต่างแล้ว แต่คลังยังไม่แจ้งสาเหตุและจำนวนที่ขอปรับ */
    public function needsVarianceExplanation(): bool
    {
        return $this->variance_explained_at === null && $this->varianceItems()->isNotEmpty();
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

    /** สถานะที่แสดงบนหน้าจอ ใบที่ปรับยอดแล้วแยกว่ารอบันทึกบัญชีหรือจบแล้ว */
    public function statusLabel(): string
    {
        if ($this->status !== 'verified') {
            return __(self::$statuses[$this->status] ?? $this->status);
        }

        return match (true) {
            $this->needsAccounting() => __('ปรับยอดแล้ว รอบันทึกบัญชี'),
            $this->varianceItems()->isEmpty() => __('นับตรง จบการตรวจนับ'),
            default => __('ปรับยอดแล้ว จบการตรวจนับ'),
        };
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
