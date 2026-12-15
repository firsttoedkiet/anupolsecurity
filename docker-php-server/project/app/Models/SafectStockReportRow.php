<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SafectStockReportRow extends Model
{
    protected $fillable = [
        'safect_stock_report_id',
        'sort_order',
        'item_key',
        'item_label',
        'unit_price',
        'opening_stock',
        'daily_quantities',
        'withdraw_amount',
        'remarks',
        'total_daily',
        'closing_balance',
    ];

    protected $casts = [
        'unit_price' => 'decimal:2',
        'opening_stock' => 'integer',
        'daily_quantities' => 'array',
        'withdraw_amount' => 'integer',
        'total_daily' => 'integer',
        'closing_balance' => 'integer',
    ];

    public function report(): BelongsTo
    {
        return $this->belongsTo(SafectStockReport::class, 'safect_stock_report_id');
    }
}
