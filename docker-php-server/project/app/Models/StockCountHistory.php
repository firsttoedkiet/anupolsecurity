<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/** ประวัติใบตรวจนับ เพิ่มได้อย่างเดียว ห้ามแก้หรือลบ */
class StockCountHistory extends Model
{
    protected $fillable = [
        'parent_id',
        'stock_count_id',
        'round_no',
        'action',
        'actor_id',
        'co_counter_ids',
        'co_counter_names',
        'occurred_at',
        'notes',
        'items_snapshot',
    ];

    protected $casts = [
        'round_no' => 'integer',
        'actor_id' => 'integer',
        'co_counter_ids' => 'array',
        'co_counter_names' => 'array',
        'occurred_at' => 'datetime',
        'items_snapshot' => 'array',
    ];

    public static $actions = [
        'created' => 'สร้างใบตรวจนับ',
        'counted' => 'บันทึกผลนับ',
        'variance_explained' => 'แจ้งสาเหตุผลต่าง',
        'verified_step2' => 'ทวนสอบผลนับ',
        'recount_requested' => 'ส่งกลับให้นับซ้ำ',
        'approved' => 'อนุมัติปรับยอด',
        'rejected' => 'ไม่อนุมัติ ให้นับใหม่',
        'held' => 'พักรายการ',
        'resumed' => 'ปลดพักรายการ',
        'accounting_recorded' => 'บันทึกบัญชีส่วนต่าง',
        'cancelled' => 'ยกเลิกใบตรวจนับ',
    ];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Stock count history is append-only.'));
        static::deleting(fn () => throw new LogicException('Stock count history is append-only.'));
    }

    /** ใบที่ถูกส่งกลับแล้วแต่ยังไม่นับใหม่ ผลนับล่าสุดยังเป็นของรอบก่อน */
    public static function roundOfLatestCount(StockCount $count): int
    {
        return max(1, (int) $count->recount_count + (in_array($count->status, ['recount', 'rejected'], true) ? 0 : 1));
    }

    public function actionLabel(): string
    {
        return __(self::$actions[$this->action] ?? $this->action);
    }

    /** จำนวนรายการที่ผลนับไม่ตรงในรอบนั้น */
    public function varianceCount(): int
    {
        return collect($this->items_snapshot)->filter(fn ($row) => $row['counted_qty'] !== null && (int) $row['diff_qty'] !== 0)->count();
    }

    public function stockCount()
    {
        return $this->belongsTo(StockCount::class);
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
