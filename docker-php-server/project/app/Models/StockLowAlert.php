<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockLowAlert extends Model
{
    public const STATUS_OPEN = 'open';
    public const STATUS_PR_CREATED = 'pr_created';
    public const STATUS_REVIEWED_NO_ORDER = 'reviewed_no_order';
    public const STATUS_RESTOCKED = 'restocked';

    public const LEVEL_PRE_REORDER = 'pre_reorder';
    public const LEVEL_LOW_STOCK = 'low_stock';
    public const LEVEL_OUT_OF_STOCK = 'out_of_stock';

    /** เรียงจากรุนแรงมากไปน้อย */
    public static $levels = [
        self::LEVEL_OUT_OF_STOCK => ['label' => 'หมดคลัง', 'severity' => 'critical', 'badge' => 'background:#b91c1c;color:#fff'],
        self::LEVEL_LOW_STOCK => ['label' => 'ถึงจุดสั่งซื้อ', 'severity' => 'warn', 'badge' => 'background:#c2410c;color:#fff'],
        self::LEVEL_PRE_REORDER => ['label' => 'ใกล้ถึงจุดสั่งซื้อ', 'severity' => 'info', 'badge' => 'background:#fde047;color:#422006'],
    ];

    /** ยิ่งมากยิ่งรุนแรง 0 คือไม่ต้องเตือน */
    public static function rank(?string $level): int
    {
        $position = array_search($level, array_keys(self::$levels), true);

        return $position === false ? 0 : count(self::$levels) - $position;
    }

    /** จำนวนแนะนำให้สั่ง เติมให้ถึงจุดเตือนล่วงหน้า หรือสองเท่าของจุดสั่งซื้อ */
    public function suggestedOrderQty(): int
    {
        return max(1, ((int) $this->pre_reorder_qty ?: (int) $this->min_stock * 2) - (int) $this->current_qty);
    }

    protected $fillable = [
        'parent_id',
        'stock_item_id',
        'warehouse_id',
        'current_qty',
        'min_stock',
        'pre_reorder_qty',
        'alert_level',
        'status',
        'purchase_request_id',
        'reviewed_by',
        'reviewed_at',
        'review_notes',
        'last_checked_at',
    ];

    protected $casts = [
        'parent_id' => 'integer',
        'stock_item_id' => 'integer',
        'warehouse_id' => 'integer',
        'current_qty' => 'integer',
        'min_stock' => 'integer',
        'pre_reorder_qty' => 'integer',
        'purchase_request_id' => 'integer',
        'reviewed_by' => 'integer',
        'reviewed_at' => 'datetime',
        'last_checked_at' => 'datetime',
    ];

    public static $statuses = [
        self::STATUS_OPEN => 'รอตรวจสอบ',
        self::STATUS_PR_CREATED => 'เปิด PR แล้ว',
        self::STATUS_REVIEWED_NO_ORDER => 'ตรวจสอบแล้ว (ยังไม่เติม)',
        self::STATUS_RESTOCKED => 'เติมสต็อกแล้ว',
    ];

    public function stockItem()
    {
        return $this->belongsTo(StockItem::class, 'stock_item_id');
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function purchaseRequest()
    {
        return $this->belongsTo(PurchaseRequest::class, 'purchase_request_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
