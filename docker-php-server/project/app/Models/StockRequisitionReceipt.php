<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockRequisitionReceipt extends Model
{
    protected $fillable = [
        'parent_id',
        'stock_requisition_id',
        'round_no',
        'guard_user_id',
        'received_by',
        'received_at',
        'charge_date',
        'amount',
        'deduction_mode',
        'installments',
        'received_attachment',
    ];

    protected $casts = [
        'parent_id' => 'integer',
        'stock_requisition_id' => 'integer',
        'round_no' => 'integer',
        'guard_user_id' => 'integer',
        'received_by' => 'integer',
        'received_at' => 'datetime',
        'charge_date' => 'date',
        'amount' => 'decimal:2',
        'installments' => 'integer',
    ];

    public function requisition()
    {
        return $this->belongsTo(StockRequisition::class, 'stock_requisition_id');
    }

    public function items()
    {
        return $this->hasMany(StockRequisitionReceiptItem::class, 'receipt_id');
    }

    public function receiver()
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function guardUser()
    {
        return $this->belongsTo(User::class, 'guard_user_id');
    }
}
