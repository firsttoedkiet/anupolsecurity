<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssetInspection extends Model
{
    public static $statuses = [
        'draft' => 'รอดำเนินการ',
        'completed' => 'ตรวจเสร็จสิ้น',
    ];

    protected $fillable = [
        'stock_requisition_id',
        'requester_affiliation',
        'warehouse_id',
        'inspected_at',
        'inspector_id',
        'purchaser_id',
        'notes',
        'status',
        'signed_attachment',
        'inspector_signature',
        'purchaser_signature',
        'parent_id',
    ];

    protected $casts = [
        'inspected_at' => 'date',
    ];

    public function stockRequisition()
    {
        return $this->belongsTo(StockRequisition::class);
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    /** มีผู้ลงนามครบทั้งสองช่อง โดยใช้ชื่อแทนลายเซ็นได้ */
    public function hasBothSigners(): bool
    {
        return ($this->inspector_signature || $this->inspector_id) && ($this->purchaser_signature || $this->purchaser_id);
    }

    public function inspector()
    {
        return $this->belongsTo(User::class, 'inspector_id');
    }

    public function purchaser()
    {
        return $this->belongsTo(User::class, 'purchaser_id');
    }

    public function items()
    {
        return $this->hasMany(AssetInspectionItem::class);
    }
}
