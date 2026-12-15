<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UnitAssetRegisterLine extends Model
{
    protected $fillable = [
        'unit_asset_register_id',
        'line_no',
        'item_name',
        'quantity',
        'qty_normal',
        'qty_damaged',
        'qty_lost',
        'remarks',
    ];

    public function register(): BelongsTo
    {
        return $this->belongsTo(UnitAssetRegister::class, 'unit_asset_register_id');
    }
}
