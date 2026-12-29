<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockLowAlert extends Model
{
    public const STATUS_OPEN = 'open';
    public const STATUS_PR_CREATED = 'pr_created';
    public const STATUS_REVIEWED_NO_ORDER = 'reviewed_no_order';
    public const STATUS_RESTOCKED = 'restocked';

    protected $fillable = [
        'parent_id',
        'stock_item_id',
        'warehouse_id',
        'current_qty',
        'min_stock',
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
