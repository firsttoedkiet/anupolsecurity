<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * อุปกรณ์ตามสัญญา: site = จำนวนรวมทั้งหน่วยงาน, personal = จำนวนต่อ รปภ. 1 คน
 * ชุดหลายไซซ์ผูกด้วย item_group_code แทน stock_item_id
 */
class ContractEquipmentItem extends Model
{
    public const SCOPES = ['site', 'personal'];

    protected $fillable = [
        'parent_id',
        'security_employment_contract_id',
        'equipment_scope',
        'stock_item_id',
        'item_group_code',
        'item_name',
        'quantity',
        'unit',
        'unit_price',
        'is_chargeable_to_guard',
        'source_type',
        'remark',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
        'is_chargeable_to_guard' => 'boolean',
    ];

    public function contract()
    {
        return $this->belongsTo(SecurityEmploymentContract::class, 'security_employment_contract_id');
    }

    public function stockItem()
    {
        return $this->belongsTo(StockItem::class);
    }
}
